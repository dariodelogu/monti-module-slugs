<?php
	namespace App\Modules\Slugs;

	class Bootstrap {

		public function init() {
			\App\System\Project::pushModule("Slugs", Slugs::class);
		}
	}
