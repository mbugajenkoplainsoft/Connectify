<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Database\Schema\Blueprint;

class GenerateFactories extends Command
{
    protected $signature = 'factories:generate';
    protected $description = 'Generate factories from database tables';

    public function handle()
    {
        $tables = [
            'users',
            'profiles',
            'matching',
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
        // use singular studly name so "settings_user" -> SettingsUser etc.
        $modelName = Str::studly(Str::singular($table));
        $factoryPath = database_path("factories/{$modelName}Factory.php");

        // grab columns from schema (assumes connection is up)
        $columns = Schema::getColumnListing($table);

        $fields = [];
        foreach ($columns as $column) {
            if (in_array($column, ['id', 'created_at', 'updated_at', 'deleted_at'])) {
                continue;
            }

            $fields[] = "            '{$column}' => {$this->fakerExpression($table, $column)},";
        }

        $fieldLines = implode("\n", $fields);

        $content = "<?php

namespace Database\\Factories;

use Illuminate\\Database\\Eloquent\\Factories\\Factory;

/**
 * @extends \\Illuminate\\Database\\Eloquent\\Factories\\Factory<\\App\\Models\\{$modelName}>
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
{$fieldLines}
        ];
    }
}
";

        file_put_contents($factoryPath, $content);
        $this->info("Created: {$modelName}Factory");
    }

    /**
     * Return a PHP expression (as string) that will be placed in the
     * generated factory.  It must *not* include the trailing comma.
     */
    protected function fakerExpression(string $table, string $column): string
    {
        $type = Schema::getColumnType($table, $column);
        // adapter inconsistencies: treat varchar like string
        if ($type === 'varchar') {
            $type = 'string';
        }

        // name-based overrides
        // treat verification timestamps specially
        if ($column === 'email_verified_at') {
            return 'now()';
        }
        if (preg_match('/^email$/i', $column)) {
            return '$this->faker->unique()->safeEmail()';
        }
        if (preg_match('/password/i', $column)) {
            return "bcrypt('password')"; // default password
        }
        if (preg_match('/_id$/', $column)) {
            // foreign keys: generate small integer placeholder
            return '$this->faker->numberBetween(1, 10)';
        }
        if (preg_match('/username|handle/i', $column)) {
            return '$this->faker->userName()';
        }
        if (preg_match('/name/i', $column) && in_array($type, ['string','text'])) {
            return '$this->faker->name()';
        }

        switch ($type) {
            case 'string':
            case 'text':
                return '$this->faker->sentence(3)';
            case 'integer':
            case 'bigint':
            case 'smallint':
            case 'mediumint':
                return '$this->faker->numberBetween(1, 100)';
            case 'boolean':
                return '$this->faker->boolean()';
            case 'date':
            case 'datetime':
            case 'timestamp':
                return '$this->faker->dateTime()->format(\'Y-m-d H:i:s\')';
            case 'json':
                return '[]';
            default:
                return 'null';
        }
    }
}