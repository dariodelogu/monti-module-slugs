<?php
	namespace App\Modules\Slugs;

	use Illuminate\Database\Schema\Blueprint;

	class Slugs extends \App\System\MVC\Controller {
		public function setupDatabase(array $options = []) {
			$schema = \App\System\Database::schema();

			if(!$schema->hasTable("slugs")) {
				$schema->create("slugs", function(Blueprint $table) {
					$table->integer("id", true);
					$table->string("title");
					$table->string("model_type", 100);
					$table->integer("model_id");
					$table->dateTime("created_at")->useCurrent();
					$table->dateTime("updated_at")->useCurrent()->useCurrentOnUpdate();
					$table->index("model_id");
					$table->unique("title");
				});
			}
		}
	}