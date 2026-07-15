<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('category_questions')) {
            return;
        }

        Schema::table('category_questions', function (Blueprint $table) {
            if (!Schema::hasColumn('category_questions', 'question_weight')) {
                $table->unsignedTinyInteger('question_weight')->default(60)->after('options');
            }

            if (!Schema::hasColumn('category_questions', 'positive_route')) {
                $table->string('positive_route')->nullable()->after('question_weight');
            }

            if (!Schema::hasColumn('category_questions', 'negative_route')) {
                $table->string('negative_route')->nullable()->after('positive_route');
            }

            if (!Schema::hasColumn('category_questions', 'negative_symptom_id')) {
                $table->foreignId('negative_symptom_id')
                    ->nullable()
                    ->after('negative_route')
                    ->constrained('symptoms')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('category_questions', 'positive_excludes_symptom_ids')) {
                $table->json('positive_excludes_symptom_ids')->nullable()->after('negative_symptom_id');
            }

            if (!Schema::hasColumn('category_questions', 'negative_excludes_symptom_ids')) {
                $table->json('negative_excludes_symptom_ids')->nullable()->after('positive_excludes_symptom_ids');
            }

            if (!Schema::hasColumn('category_questions', 'branch_tags')) {
                $table->json('branch_tags')->nullable()->after('negative_excludes_symptom_ids');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('category_questions')) {
            return;
        }

        if (Schema::hasColumn('category_questions', 'negative_symptom_id')) {
            Schema::table('category_questions', function (Blueprint $table) {
                $table->dropForeign(['negative_symptom_id']);
            });
        }

        Schema::table('category_questions', function (Blueprint $table) {
            $columns = [
                'question_weight',
                'positive_route',
                'negative_route',
                'negative_symptom_id',
                'positive_excludes_symptom_ids',
                'negative_excludes_symptom_ids',
                'branch_tags',
            ];

            $dropColumns = array_values(array_filter(
                $columns,
                fn ($column) => Schema::hasColumn('category_questions', $column)
            ));

            if (!empty($dropColumns)) {
                $table->dropColumn($dropColumns);
            }
        });
    }
};
