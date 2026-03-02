<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class GenerateFactories extends Command
{
    protected $signature = 'factories:generate';
    protected $description = 'Generate factories from database tables';

    public function handle()
    {
        $tables = [
            'profiles',
            'matches',
            'interest_tags',
            'interest_categories',
            'mbti',
            'horoscope',
            'horoscope_signs',
            'horoscope_types',
            'settings_user',
            'settings_accessibility',
            'settings_data_privacy',
            'settings_preferences',
            'settings_profile_transparency',
        ];

        foreach ($tables as $table) {
            $this->createFactory($table);
        }

        $this->info('Factories generated!');
    }

    protected function createFactory($table)
    {
        $modelName = ucfirst(rtrim($table, 's'));
        $factoryPath = database_path("factories/{$modelName}Factory.php");

        // Get columns
        $columns = Schema::getColumnListing($table);
        
        $content = "<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\\App\\Models\\{$modelName}>
 */
class {$modelName}Factory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Add your fake data here
        ];
    }
}
";

        file_put_contents($factoryPath, $content);
        $this->info("Created: {$modelName}Factory");
    }
}