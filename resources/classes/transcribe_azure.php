<?php

/**
* transcribe_azure class
*
*/
class transcribe_azure implements transcribe_interface {

	/**
	 * declare private variables
	 */
	private $api_key;
	private $region;
	private $language;
	private $path;
	private $filename;
	private $audio_string;
	private $audio_mime_type;
	private $format;
	private $voice;
	private $message;
	private $model;
	private $translate;

	/**
	 * called when the object is created
	 */
	public function __construct($settings) {

		//build the setting object and get the recording path
		$this->api_key = $settings->get('transcribe', 'api_key');
		$this->region = $settings->get('transcribe', 'region');
		$this->language = $settings->get('transcribe', 'language');

	}

	public function set_path(string $audio_path) {
		$this->path = $audio_path;
	}

	public function set_filename(string $audio_filename) {
		$this->filename = $audio_filename;
	}

	public function set_audio_string(string $audio_string) {
		$this->audio_string = $audio_string;
	}

	public function set_audio_mime_type(string $audio_mime_type) {
		$this->audio_mime_type = $audio_mime_type;
	}

	public function set_format(string $audio_format) {
		$this->format = $audio_format;
	}

	public function set_voice(string $audio_voice) {
		$this->voice = $audio_voice;
	}

	public function set_language(string $audio_language) {
		$this->language = $audio_language;
	}

	public function set_translate(string $audio_translate) {
		$this->translate = $audio_translate;
	}

	public function set_message(string $audio_message) {
		$this->message = $audio_message;
	}

	public function is_language_enabled() : bool {
		//return the whether engine is handles languages
		return false;
	}

	public function is_translate_enabled() : bool {
		//return the whether engine is able to translate
		return false;
	}

	public function get_languages() : array {
		//create the languages array
		$languages = array(
			"af" => "Afrikaans",
			"ar" => "Arabic",
			"hy" => "Armenian",
			"az" => "Azerbaijani",
			"be" => "Belarusian",
			"bs" => "Bosnian",
			"bg" => "Bulgarian",
			"ca" => "Catalan",
			"zh" => "Chinese",
			"hr" => "Croatian",
			"cs" => "Czech",
			"da" => "Danish",
			"nl" => "Dutch",
			"en" => "English",
			"et" => "Estonian",
			"fi" => "Finnish",
			"fr" => "French",
			"gl" => "Galician",
			"de" => "German",
			"el" => "Greek",
			"he" => "Hebrew",
			"hi" => "Hindi",
			"hu" => "Hungarian",
			"is" => "Icelandic",
			"id" => "Indonesian",
			"it" => "Italian",
			"ja" => "Japanese",
			"kn" => "Kannada",
			"kk" => "Kazakh",
			"ko" => "Korean",
			"lv" => "Latvian",
			"lt" => "Lithuanian",
			"mk" => "Macedonian",
			"ms" => "Malay",
			"mr" => "Marathi",
			"mi" => "Maori",
			"ne" => "Nepali",
			"no" => "Norwegian",
			"fa" => "Persian",
			"pl" => "Polish",
			"pt" => "Portuguese",
			"ro" => "Romanian",
			"ru" => "Russian",
			"sr" => "Serbian",
			"sk" => "Slovak",
			"sl" => "Slovenian",
			"es" => "Spanish",
			"sw" => "Swahili",
			"sv" => "Swedish",
			"tl" => "Tagalog",
			"ta" => "Tamil",
			"th" => "Thai",
			"tr" => "Turkish",
			"uk" => "Ukrainian",
			"ur" => "Urdu",
			"vi" => "Vietnamese",
			"cy" => "Welsh"
		);

		//return the languages array
		return $languages;
	}

	/**
	 * transcribe - speech to text
	 */
	public function transcribe(?string $output_type = 'text') : string {

		//get the content type
		if (file_exists($this->path.'/'.$this->filename)) {
			$path_array = pathinfo($this->path.'/'.$this->filename);
			if ($path_array['extension'] == "mp3") {
				$content_type = 'audio/mp3';
			}
			if ($path_array['extension'] == "wav") {
				$content_type = 'audio/wav';
			}
		}
		elseif (!empty($this->audio_string)) {
			$content_type = $this->audio_mime_type;
		}

		//start output buffer
		ob_start();

		//capture the curl verbose debug output in memory (it contains the
		//Authorization header with the access token) so it is never leaked
		//to the response or the error log
		$out = fopen('php://memory', 'w+');

		if (isset($this->api_key) && $this->api_key != '') {
			$url = "https://" . $this->region . ".api.cognitive.microsoft.com/speechtotext/transcriptions:transcribe?api-version=2025-10-15";
			$file_path = $this->path . '/' . $this->filename;
			$headers = [
				"Content-type: multipart/form-data",
				"Ocp-Apim-Subscription-Key: " . $this->api_key
			];

			//initialize a curl handle
			$ch = curl_init($url);

			//set the request method to POST
			curl_setopt($ch, CURLOPT_POST, true);

			//send the http headers
			curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

			//Set definition
			$form = [
				'definition' => json_encode([
					'enhancedMode' => [
						'enabled' => true,
						'task' => 'transcribe'
					],
					'diarization' => [
						'enabled' => true
					]
				])
			];

			//prepare to send the file or audio
			if (file_exists($this->path.'/'.$this->filename)) {
				//send the file using "audio" as the form field name
				$form['audio'] = new CURLFile($file_path, $content_type);
			}
			elseif (!empty($this->audio_string)) {
				//send the audio from as a string
				$form['audio'] = new CURLStringFile($this->audio_string, $content_type);
			}
			else {
				//audio file or string not found
				return false;
			}

			//set the POST fields for the curl request
			curl_setopt($ch, CURLOPT_POSTFIELDS, $form);

			//return the response as a string instead of outputting it directly
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

			//add verbose for debugging
			curl_setopt($ch, CURLOPT_VERBOSE, true);
			curl_setopt($ch, CURLOPT_STDERR, $out);

			//run the curl request to transcribe the message
			$json_response = curl_exec($ch);

			//check for errors
			if (curl_errno($ch)) {
				echo 'Error: ' . curl_error($ch);
				exit;
			}

			//close the handle
			curl_close($ch);

			//convert the json to an a
			$array = json_decode($json_response, true);

			//validate the json
			if ($array === null) {
				return 'invalid json';
			}

			if ($output_type === 'json') {
				$segments = [];
				foreach ($array['phrases'] as $row) {
					$segments[] = [
						'speaker' => $row['speaker'] ?? '1',
						'start' => round($row['offsetMilliseconds'] / 1000, 3),
						'end' => round(($row['offsetMilliseconds'] + $row['durationMilliseconds']) / 1000, 3),
						'text' => $row['text'] ?? ''
					];
				}
				$this->message = json_encode(['segments' => $segments], JSON_PRETTY_PRINT);
			} else {
				$this->message = $array['combinedPhrases'][0]['text'] ?? '';
			}
		}

		return $this->message;

	}

}
