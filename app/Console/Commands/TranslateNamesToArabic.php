<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Stichoza\GoogleTranslate\GoogleTranslate;
use App\Models\FoodCategory;

class TranslateNamesToArabic extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translate:names-arabic';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Translate English names to Arabic and save them to another column';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        // Initialize the Google Translator
        $translator = new GoogleTranslate('ar'); // Translate to Arabic

        // Fetch records where the arabic_name column is null
        $names = FoodCategory::whereNull('name_ar')->get();

        foreach ($names as $record) {
            try {
                // Translate the name
                $translatedName = $translator->translate($record->name);

                // Update the record with the translated name
                $record->name_ar = $translatedName;
                $record->save();

                echo "Translated: {$record->name} -> {$translatedName}";
            } catch (\Exception $e) {
                // Handle errors (e.g., if Google Translate API fails)
                $this->error("Failed to translate: {$record->name}");
            }
        }

        return 0;
    }
}
