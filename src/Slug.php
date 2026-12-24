<?php
	namespace App\Modules\Slugs;

	class Slug extends \App\System\MVC\Model {

		protected $fillable = ["title"];
		
		/**
		 * @param      string  $title  Slug to look for
		 * @param      array  $options  "exclude": list of model ids to ignore, "model_type": class of those models.
		 *                              Without "model_type" the ids are ignored for every model
		 * @return     bool
		 */
		public static function exists(string $title, array $options = []) {
			$excluded_ids = $options["exclude"] ?? [];
			$excluded_type = $options["model_type"] ?? null;
			$query = Slug::where("title", $title);
			if($excluded_type === null) {
				$query->whereNotIn("model_id", $excluded_ids);
			}
			else {
				//the same id of another model is not ignored
				$query->whereNot(function($excluded) use ($excluded_type, $excluded_ids) {
					$excluded->where("model_type", $excluded_type)
						->whereIn("model_id", $excluded_ids);
				});
			}
			return $query->first() != null;
		}

		/**
		 * Next number among "slug", "slug-1", "slug-2"..., never one already taken.
		 * @param      string  $slug  Base slug
		 * @return     int
		 */
		public static function getProgressive(string $slug) {
			//regular expressions change with the database: it only filters by the start of the title
			$pattern = "/^" . preg_quote($slug, "/") . "(-[0-9]+)?$/iu";
			$titles = Slug::whereLike("title", $slug . "%")->pluck("title")
				->filter(fn($title) => preg_match($pattern, $title) === 1);
			$highest_number = 0;
			foreach($titles as $title) {
				$suffix = substr($title, strlen($slug) + 1);
				$highest_number = max($highest_number, (int)$suffix);
			}
			//numbers of deleted slugs are not reused
			return max($highest_number, $titles->count()) + 1;
		}

		/**
		 * @return     \Illuminate\Database\Eloquent\Relations\BelongsTo
		 */
		public function language() {
			return $this->belongsTo(\App\System\Translation\Language::class);
		}

		/**
		 * Lowercase, no accents, dashes for spaces, no other special characters.
		 * @param      string  $str  Text to convert
		 * @return     string
		 */
		public static function prepare(string $str) {
			//to ASCII first: also the letters such as ł and č, and the Cyrillic ones
			$str = mb_strtolower(\Illuminate\Support\Str::ascii($str));
			$str = preg_replace("/\s+/", "-", $str);
			$str = preg_replace("/[^a-z0-9_-]+/", "", $str);
			$str = preg_replace("/-+/", "-", $str);
			$str = preg_replace("/_+/", "_", $str);
			return trim($str, "-");
		}

	    /**
	     * Resolved from "model_type" and "model_id".
	     * @return     \Illuminate\Database\Eloquent\Relations\BelongsTo
	     */
	    public function model() {
	    	return $this->belongsTo($this->model_type, "model_id");
	    }
	}