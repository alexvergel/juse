<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const LEGACY_PANEL_ID = 'marketing-sistemas';

    private const SPLIT_PANEL_IDS = ['marketing', 'sistemas'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (DB::table('roles')->whereNotNull('panel_ids')->get(['id', 'panel_ids']) as $role) {
            $panelIds = $this->decodePanelIds($role->panel_ids);

            if (! in_array(self::LEGACY_PANEL_ID, $panelIds, true)) {
                continue;
            }

            $panelIds = array_values(array_unique([
                ...array_diff($panelIds, [self::LEGACY_PANEL_ID]),
                ...self::SPLIT_PANEL_IDS,
            ]));

            DB::table('roles')
                ->where('id', $role->id)
                ->update(['panel_ids' => json_encode($panelIds, JSON_THROW_ON_ERROR)]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (DB::table('roles')->whereNotNull('panel_ids')->get(['id', 'panel_ids']) as $role) {
            $panelIds = $this->decodePanelIds($role->panel_ids);

            if (
                ! in_array(self::SPLIT_PANEL_IDS[0], $panelIds, true)
                || ! in_array(self::SPLIT_PANEL_IDS[1], $panelIds, true)
            ) {
                continue;
            }

            // Keep a single-area grant narrow when rolling back to the combined panel.
            $panelIds = array_values(array_unique([
                ...array_diff($panelIds, self::SPLIT_PANEL_IDS),
                self::LEGACY_PANEL_ID,
            ]));

            DB::table('roles')
                ->where('id', $role->id)
                ->update(['panel_ids' => json_encode($panelIds, JSON_THROW_ON_ERROR)]);
        }
    }

    /**
     * @return list<string>
     */
    private function decodePanelIds(mixed $panelIds): array
    {
        if (! is_string($panelIds)) {
            throw new UnexpectedValueException('Role panel assignments must be stored as JSON.');
        }

        $decodedPanelIds = json_decode($panelIds, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($decodedPanelIds) || ! array_is_list($decodedPanelIds)) {
            throw new UnexpectedValueException('Role panel assignments must be a JSON list.');
        }

        foreach ($decodedPanelIds as $panelId) {
            if (! is_string($panelId)) {
                throw new UnexpectedValueException('Role panel assignments must contain strings.');
            }
        }

        return $decodedPanelIds;
    }
};
