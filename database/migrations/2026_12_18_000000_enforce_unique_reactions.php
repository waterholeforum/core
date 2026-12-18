<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Waterhole\Database\Migration;
use Waterhole\Models\Reaction;

return new class extends Migration {
    // Keep both foreign keys out of the leading position so MySQL retains their indexes.
    private const COLUMNS = ['content_type', 'content_id', 'user_id', 'reaction_type_id'];

    public function up(): void
    {
        DB::table('reaction_sets')->update(['allow_multiple' => true]);

        $duplicates = Reaction::whereNotIn(
            'id',
            DB::table('reactions')->selectRaw('min(id)')->groupBy(self::COLUMNS),
        )
            ->with(['content' => fn($query) => $query->withoutGlobalScopes()])
            ->get();

        DB::transaction(function () use ($duplicates) {
            $duplicates->each->delete();

            $duplicates
                ->pluck('content')
                ->filter()
                ->uniqueStrict()
                ->each(fn($content) => $content->recalculateScore()->save());
        });

        Schema::table('reactions', function (Blueprint $table) {
            $table->unique(self::COLUMNS, 'reactions_user_content_type_unique');
            $table->dropIndex(['content_type', 'content_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reactions', function (Blueprint $table) {
            $table->index(['content_type', 'content_id']);
            $table->dropUnique('reactions_user_content_type_unique');
        });
    }
};
