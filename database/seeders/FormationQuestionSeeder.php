<?php

namespace Database\Seeders;

use App\Models\FormationModule;
use App\Models\FormationQuestion;
use App\Models\FormationQuestionReply;
use App\Models\User;
use Illuminate\Database\Seeder;

class FormationQuestionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $module = FormationModule::query()
            ->where('is_active', true)
            ->with('formation.user')
            ->first();

        if (! $module || ! $module->formation->user) {
            return;
        }

        $learner = User::query()
            ->where('id', '!=', $module->formation->user->getKey())
            ->first() ?? User::factory()->create();

        $question = FormationQuestion::query()->firstOrCreate(
            [
                'formation_module_id' => $module->getKey(),
                'user_id' => $learner->getKey(),
                'title' => 'Comment utiliser cette relation dans mon modèle ?',
            ],
            ['body' => 'Je souhaite relier mes enregistrements au module et afficher les éléments associés. Quelle méthode de relation convient ici?'],
        );

        FormationQuestionReply::query()->firstOrCreate(
            [
                'formation_question_id' => $question->getKey(),
                'user_id' => $module->formation->user->getKey(),
            ],
            ['body' => 'Déclarez la relation sur le modèle, puis utilisez-la depuis la requête ou la vue. Vérifiez aussi la clé étrangère définie dans la migration.'],
        );
    }
}
