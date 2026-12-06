<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Sparepart;
use App\Models\StockRequest;
use App\Models\Store;
use App\Models\Supply;
use App\Models\SupplyMovement;
use App\Models\User;
use App\Models\Workorder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * The one place that knows how the warehouse (`supplies`) relates to Supply
 * work orders.
 *
 *  - A work order's ink / gas / consumable / other lines are turned into
 *    warehouse lines by linesFor(); each resolves to exactly one `supplies` row
 *    through (category, item_key). An item that was never in the warehouse is
 *    added to it at quantity 0 the first time it is asked for, so nothing can
 *    be requested "outside" the inventory.
 *  - Stock leaves the warehouse when the order is CLOSED (delivered) and comes
 *    back if a closed order is reopened. A rejection also sets wo_status to
 *    Closed — that is not a delivery and never touches stock.
 *  - With enforcement on (settings.inventoryEnforce), an order cannot be closed
 *    while the warehouse is short. With it off the module only keeps count, and
 *    a balance may go negative to show what was issued without being recorded.
 *
 *  - SPARE PARTS are warehouse items too (category `sparepart`, item_key
 *    "sp:{spareparts.id}"). The `spareparts` table stays as the catalogue the
 *    purchase-order / take-part screens hang off, and its `qty` is kept equal
 *    to the warehouse balance (syncSparepart / mirrorToSparepart). A repair
 *    order's needed parts are its lines: held from the moment the quotation is
 *    approved, issued when the parts are installed.
 *  - RESERVATION: from the moment a manager approves a request until it is
 *    closed, what it still needs is held for it. Nothing is written for that —
 *    reserved() derives it from the open approved orders — so it can never
 *    drift from them. «Available» everywhere means on hand − reserved.
 *  - PARTIAL ISSUE: an order may be issued in parts. What has left the
 *    warehouse for it is the net of its out/return movements per item
 *    (issuedFor()); closing issues whatever remains.
 *
 * Every quantity change goes through move() so the ledger and the balance can
 * never disagree.
 */
class Inventory
{
    public const CATEGORIES = [
        'ink'        => 'أحبار / Ink',
        'gas'        => 'غازات / Gas',
        'consumable' => 'مستهلكات / Consumables',
        'other'      => 'أخرى / Other',
        'sparepart'  => 'قطع غيار / Spare parts',
        'general'    => 'عام / General',
    ];

    /** value (as stored on the work order) => Arabic name. Mirrors GAS_OPTIONS in gas-items.js. */
    public const GASES = [
        'Nitrogen'        => 'نيتروجين',
        'Liquid Nitrogen' => 'نيتروجين سائل',
        'Helium'          => 'هيليوم',
        'Argon'           => 'أرجون',
        'Oxygen'          => 'أكسجين',
        'CO2'             => 'ثاني أكسيد الكربون',
        'Acetylene'       => 'أسيتيلين',
        'Hydrogen'        => 'هيدروجين',
        'Zero Air'        => 'هواء صفري',
        'Mixed Gas'       => 'غاز مخلوط',
    ];

    /** Arabic value (as stored on the work order) => English name. Mirrors OTHER_ITEMS in gas-items.js. */
    public const OTHER_ITEMS = [
        'أكياس نفايات - صغير'                           => 'Waste Bags - Small',
        'أكياس نفايات - كبير'                           => 'Waste Bags - Large',
        'ملفات'                                         => 'Files',
        'حاوية حفظ ملفات بلاستيكية حجم ٢٥٠ لتر'          => 'Plastic File Box 250L',
        'أظرف صغيرة بيضاء لحفظ كروت عينات دم (١٠٠ ظرف)' => 'White Envelopes for Blood-Sample Cards',
    ];

    public const INK_COLORS = [
        'black'   => 'أسود',
        'cyan'    => 'سماوي',
        'magenta' => 'أرجواني',
        'yellow'  => 'أصفر',
    ];

    /** True while move() is writing — silences the Supply model's own ledger hooks. */
    public static bool $muted = false;

    private static ?bool $ready = null;

    // ─────────────────────────────────────────────────────────────
    // State
    // ─────────────────────────────────────────────────────────────

    /**
     * Whether the inventory tables exist. deploy.yml never runs `migrate`, so
     * on the first call after new files land this applies the module's own
     * migration; if that is not possible everything degrades to "no inventory"
     * rather than breaking the supply work-order screens.
     */
    public static function ready(): bool
    {
        if (self::$ready === true) {
            return true;
        }

        try {
            $installed = fn () => Schema::hasColumn('supplies', 'item_key')
                && Schema::hasTable('supply_movements')
                && Schema::hasTable('stock_request_items');

            if (! $installed() && ! app()->runningInConsole()) {
                Artisan::call('migrate', [
                    '--path'  => 'database/migrations/2026_11_30_000000_add_inventory_to_supplies.php',
                    '--force' => true,
                ]);
            }

            return self::$ready = $installed();
        } catch (\Throwable $e) {
            Log::warning('Inventory: schema not available — ' . $e->getMessage());

            return false;
        }
    }

    public static function enforced(): bool
    {
        if (! self::ready()) {
            return false;
        }

        try {
            return Schema::hasColumn('settings', 'inventoryEnforce')
                && Setting::query()->value('inventoryEnforce') === 'YES';
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function setEnforced(bool $on): void
    {
        $setting = Setting::query()->first() ?: new Setting();
        $setting->inventoryEnforce = $on ? 'YES' : 'NO';
        $setting->save();
    }

    // ─────────────────────────────────────────────────────────────
    // Identity
    // ─────────────────────────────────────────────────────────────

    public static function norm(?string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $value)));
    }

    /** MUST stay in step with stockKey() in public/js/gas-items.js. */
    /**
     * A cartridge code, however the printer list wrote it: "(05A)" and "05A"
     * are one cartridge. Multi-word names such as "(125A Set)" are left alone.
     * MUST stay in step with stockKey() in public/js/gas-items.js.
     */
    public static function inkCode(?string $code): string
    {
        $code = self::norm($code);

        return preg_match('/^[(]([^ ()|]+)[)]$/u', $code, $m) ? $m[1] : $code;
    }

    public static function keyFor(?string $category, ?string $group, ?string $variant, ?string $nameEn, ?string $nameAr = null): string
    {
        $key = match ($category) {
            'ink'        => self::inkCode($group) . '|' . self::norm($variant),
            'consumable' => self::norm($group) . '|' . self::norm($nameEn),
            'other'      => self::norm($nameAr ?: $nameEn),
            default      => self::norm($nameEn ?: $nameAr),
        };

        return mb_substr($key, 0, 191);
    }

    // ─────────────────────────────────────────────────────────────
    // Work order → warehouse lines
    // ─────────────────────────────────────────────────────────────

    /**
     * The warehouse lines a Supply work order asks for, one per item, with the
     * quantities of repeated items added together.
     *
     * @return array<string, array{category:string,key:string,group:?string,variant:?string,name_en:string,name_ar:string,qty:int}>
     */
    public static function linesFor(Workorder $wo): array
    {
        if (in_array($wo->type, self::PARTS_TYPES, true)) {
            return self::partLinesFor($wo);
        }

        if ($wo->type !== 'Supply') {
            return [];
        }

        $lines = [];
        $add = function (string $category, ?string $group, ?string $variant, string $nameEn, string $nameAr, $qty) use (&$lines) {
            $qty = (int) $qty;
            if ($qty <= 0 || trim($nameEn . $nameAr) === '') {
                return;
            }

            $key = self::keyFor($category, $group, $variant, $nameEn, $nameAr);
            $id = $category . '|' . $key;

            if (isset($lines[$id])) {
                $lines[$id]['qty'] += $qty;

                return;
            }

            $lines[$id] = [
                'category' => $category,
                'key'      => $key,
                'group'    => $group,
                'variant'  => $variant,
                'name_en'  => $nameEn,
                'name_ar'  => $nameAr,
                'qty'      => $qty,
            ];
        };

        switch ($wo->supply_type) {
            case 'ink':
                foreach ((array) $wo->ink_printers as $entry) {
                    $ink = trim((string) ($entry['ink'] ?? ''));
                    if ($ink === '') {
                        continue;
                    }

                    if (! empty($entry['colors']) && is_array($entry['colors'])) {
                        foreach ($entry['colors'] as $color) {
                            $c = (string) ($color['color'] ?? '');
                            $add('ink', $ink, $c, self::inkName($ink, $c, 'en'), self::inkName($ink, $c, 'ar'), $color['qty'] ?? 0);
                        }
                    } else {
                        // Legacy shape: one quantity, optionally extra black.
                        $add('ink', $ink, '', self::inkName($ink, '', 'en'), self::inkName($ink, '', 'ar'), $entry['qty'] ?? 0);
                        if (! empty($entry['extra_black'])) {
                            $add('ink', $ink, 'black', self::inkName($ink, 'black', 'en'), self::inkName($ink, 'black', 'ar'), $entry['extra_black_qty'] ?? 0);
                        }
                    }
                }
                break;

            case 'gas':
                foreach ((array) $wo->gas_items as $group) {
                    foreach ((array) ($group['gases'] ?? []) as $gas) {
                        $type = trim((string) ($gas['gas_type'] ?? ''));
                        if ($type !== '') {
                            $add('gas', null, null, $type, self::GASES[$type] ?? $type, $gas['quantity'] ?? 0);
                        }
                    }
                }
                break;

            case 'consumable':
                foreach ((array) $wo->consumable_items as $group) {
                    $instrument = trim((string) ($group['instrument'] ?? ''));
                    foreach ((array) ($group['consumables'] ?? []) as $item) {
                        $name = trim((string) ($item['name'] ?? ''));
                        if ($name !== '') {
                            $add('consumable', $instrument, null, $name, $name, $item['quantity'] ?? 0);
                        }
                    }
                }
                break;

            case 'other':
                foreach ((array) $wo->other_items as $item) {
                    $name = trim((string) ($item['name'] ?? ''));
                    if ($name !== '') {
                        $add('other', null, null, self::OTHER_ITEMS[$name] ?? $name, $name, $item['quantity'] ?? 0);
                    }
                }
                break;
        }

        return $lines;
    }

    /** Work-order types whose stock lines are their needed spare parts. */
    public const PARTS_TYPES = ['Corrective', 'PPM'];

    /** Does the warehouse follow this kind of order at all? */
    public static function tracks(Workorder $wo): bool
    {
        return $wo->type === 'Supply' || in_array($wo->type, self::PARTS_TYPES, true);
    }

    /** A repair order's needed parts (from the parts quotation), one line per part. */
    private static function partLinesFor(Workorder $wo): array
    {
        if (! $wo->exists) {
            return [];
        }

        $lines = [];
        foreach ($wo->needparts()->whereNotNull('sparepart_id')->get() as $need) {
            $qty = (int) $need->need_qty;
            if ($qty <= 0) {
                continue;
            }

            $key = 'sp:' . $need->sparepart_id;
            $id = 'sparepart|' . $key;

            if (isset($lines[$id])) {
                $lines[$id]['qty'] += $qty;

                continue;
            }

            $lines[$id] = [
                'category' => 'sparepart',
                'key'      => $key,
                'group'    => null,
                'variant'  => null,
                'name_en'  => (string) $need->name_en,
                'name_ar'  => (string) $need->name_en,
                'qty'      => $qty,
            ];
        }

        return $lines;
    }

    /**
     * When does this order start holding stock, or null if it holds none?
     *  - Supply: from its manager's approval until it is closed.
     *  - Repair / PPM: while its parts quotation is approved and the parts are
     *    not installed yet (after that they have been issued).
     */
    public static function claimAt(Workorder $wo): ?\DateTimeInterface
    {
        // Only the moment the claim began — whether the order STILL holds stock
        // is decided by reserved()'s own query. That matters while an order is
        // being closed / installed: its status has already changed, and it
        // must keep its place in the queue for that last check.
        if ($wo->type === 'Supply') {
            return $wo->approval_status !== 'Rejected' ? ($wo->approved_at_manager ?: null) : null;
        }

        if (in_array($wo->type, self::PARTS_TYPES, true)
            && in_array($wo->wo_status, ['Parts Approved', 'Parts Installed'], true)) {
            return $wo->parts_approved_at ?: $wo->updated_at;
        }

        return null;
    }

    // ─────────────────────────────────────────────────────────────
    // Spare parts ↔ warehouse
    // ─────────────────────────────────────────────────────────────

    /** True while one side is being written from the other — stops the echo. */
    public static bool $syncing = false;

    /** The warehouse row of a spare part, created (with the part's quantity) if missing. */
    public static function supplyForSparepart(Sparepart $part): Supply
    {
        $supply = Supply::where('category', 'sparepart')->where('item_key', 'sp:' . $part->id)->first();

        if ($supply) {
            return $supply;
        }

        $was = self::$syncing;
        self::$syncing = true;
        try {
            $supply = self::createItem([
                'category'    => 'sparepart',
                'item_key'    => 'sp:' . $part->id,
                'name_en'     => mb_substr((string) $part->name_en, 0, 255),
                'name_ar'     => mb_substr((string) ($part->name_ar ?: $part->name_en), 0, 255),
                'part_number' => $part->part_number,
                'part_code'   => $part->part_code,
                'price'       => (float) $part->price,
                'min_qty'     => (int) $part->min_qty,
                'unit'        => $part->unit ?: 'Each',
                'location'    => $part->location,
                'qty'         => 0,
            ]);
        } finally {
            self::$syncing = $was;
        }

        if ((int) $part->qty !== 0) {
            self::move($supply, (int) $part->qty, 'opening', null, 'رصيد قطعة الغيار / spare-part balance');
        }

        return $supply;
    }

    /**
     * A spare part was saved (its own screen, a take-part, a purchase order):
     * carry its details and its quantity over to the warehouse row. A quantity
     * that differs is written to the ledger as an adjustment.
     */
    public static function syncSparepart(Sparepart $part): void
    {
        if (self::$syncing || ! self::ready()) {
            return;
        }

        $supply = self::supplyForSparepart($part);

        $was = self::$syncing;
        self::$syncing = true;
        $muted = self::$muted;
        self::$muted = true;
        try {
            $supply->fill([
                'name_en'     => mb_substr((string) $part->name_en, 0, 255),
                'name_ar'     => mb_substr((string) ($part->name_ar ?: $part->name_en), 0, 255),
                'part_number' => $part->part_number,
                'part_code'   => $part->part_code,
                'price'       => (float) $part->price,
                'min_qty'     => (int) $part->min_qty,
                'location'    => $part->location,
            ]);
            if ($supply->isDirty()) {
                $supply->save();
            }

            if ((int) $part->qty !== (int) $supply->qty) {
                self::move($supply, (int) $part->qty - (int) $supply->qty, 'adjust', null, 'تعديل من شاشة قطع الغيار / changed on the spare-parts side');
            }
        } finally {
            self::$muted = $muted;
            self::$syncing = $was;
        }
    }

    /**
     * A warehouse row of category `sparepart` changed: keep the spare part's
     * own quantity equal to it, creating the spare part if the row is new
     * (added from the inventory screen or the stocktake import).
     */
    public static function mirrorToSparepart(Supply $supply): void
    {
        if ($supply->category !== 'sparepart' || self::$syncing) {
            return;
        }

        $was = self::$syncing;
        self::$syncing = true;
        try {
            if (! str_starts_with((string) $supply->item_key, 'sp:')) {
                $part = new Sparepart();
                $part->forceFill([
                    'name_en'     => $supply->name_en,
                    'name_ar'     => $supply->name_ar ?: $supply->name_en,
                    'part_number' => $supply->part_number,
                    'part_code'   => $supply->part_code,
                    'qty'         => (int) $supply->qty,
                    'min_qty'     => (int) $supply->min_qty,
                    'price'       => (float) $supply->price,
                    'unit'        => $supply->unit ?: 'Each',
                    'location'    => $supply->location,
                ])->saveQuietly();

                DB::table('supplies')->where('id', $supply->id)->update(['item_key' => 'sp:' . $part->id]);
                $supply->item_key = 'sp:' . $part->id;

                return;
            }

            DB::table('spareparts')->where('id', (int) substr($supply->item_key, 3))->update([
                'qty'        => (int) $supply->qty,
                'updated_at' => now(),
            ]);
        } finally {
            self::$syncing = $was;
        }
    }

    /** Gives every spare part its warehouse row. Idempotent. @return int rows created */
    public static function syncAllSpareparts(): int
    {
        if (! self::ready()) {
            return 0;
        }

        $before = Supply::where('category', 'sparepart')->count();
        foreach (Sparepart::orderBy('id')->get() as $part) {
            self::supplyForSparepart($part);
        }

        return Supply::where('category', 'sparepart')->count() - $before;
    }

    private static function inkName(string $ink, string $color, string $lang): string
    {
        $prefix = $lang === 'ar' ? 'حبر ' : 'Ink ';
        if ($color === '') {
            return $prefix . $ink;
        }

        $label = $lang === 'ar' ? (self::INK_COLORS[$color] ?? $color) : ucfirst($color);

        return $prefix . $ink . ' — ' . $label;
    }

    /** The warehouse row behind a line; created at quantity 0 when $create and it does not exist yet. */
    public static function resolve(array $line, bool $create = true): ?Supply
    {
        $supply = Supply::where('category', $line['category'])->where('item_key', $line['key'])->first();

        if ($supply || ! $create) {
            return $supply;
        }

        if ($line['category'] === 'sparepart' && ($part = Sparepart::find((int) substr($line['key'], 3)))) {
            return self::supplyForSparepart($part);
        }

        return self::createItem([
            'category'   => $line['category'],
            'item_key'   => $line['key'],
            'group_name' => $line['group'] ?? null,
            'variant'    => $line['variant'] ?? null,
            'name_en'    => $line['name_en'],
            'name_ar'    => $line['name_ar'],
        ]);
    }

    /** Creates a warehouse row without an "opening" movement (quantity starts at 0 unless given). */
    public static function createItem(array $attributes): Supply
    {
        $attributes += [
            'qty'        => 0,
            'min_qty'    => 0,
            'price'      => 0,
            'unit'       => 'Each',
            'store_id'   => self::storeId(),
            'created_by' => auth()->id() ?: (User::query()->min('id') ?: 1),
        ];

        $muted = self::$muted;
        self::$muted = true;
        try {
            return Supply::create($attributes);
        } finally {
            self::$muted = $muted;
        }
    }

    private static function storeId(): int
    {
        $id = Store::query()->min('id');
        if ($id) {
            return (int) $id;
        }

        return (int) Store::create(['name_ar' => 'المخزن الرئيسي', 'name_en' => 'Main Warehouse'])->id;
    }

    // ─────────────────────────────────────────────────────────────
    // Availability
    // ─────────────────────────────────────────────────────────────

    /**
     * What has actually left the warehouse for this order, per item
     * (supply_id => quantity). Stock RECEIVED through the order's replenishment
     * request carries the order's id too, so only out/return movements count.
     */
    public static function issuedFor(Workorder $wo): array
    {
        if (! self::ready() || ! $wo->exists) {
            return [];
        }

        return self::issueMovements($wo)
            ->selectRaw('supply_id, -SUM(qty) as issued')
            ->groupBy('supply_id')
            ->pluck('issued', 'supply_id')
            ->map(fn ($qty) => max(0, (int) $qty))
            ->all();
    }

    private static function issueMovements(Workorder $wo)
    {
        return SupplyMovement::where('workorder_id', $wo->id)->whereIn('type', ['out', 'return']);
    }

    /**
     * Quantity held for open approved orders, per item (supply_id => qty):
     * for each such order, what it asked for less what it has already been
     * issued. Derived on every call — there is no stored figure to go stale.
     *
     * @param int|null $exceptWorkorderId leave this order's own claim out
     * @param \DateTimeInterface|null $approvedBefore only orders approved before this moment
     */
    public static function reserved(?int $exceptWorkorderId = null, ?\DateTimeInterface $approvedBefore = null): array
    {
        if (! self::ready()) {
            return [];
        }

        static $cache = [];
        $cacheKey = $exceptWorkorderId . '|' . ($approvedBefore ? $approvedBefore->format('U.u') : '');
        if (isset($cache[$cacheKey]) && ! app()->runningInConsole()) {
            return $cache[$cacheKey];
        }

        // Candidates: approved, still-open Supply requests, and repair / PPM
        // orders whose parts quotation is approved but not installed yet.
        $orders = Workorder::query()
            ->where(function ($q) {
                $q->where(fn ($supply) => $supply
                        ->where('type', 'Supply')
                        ->whereNotNull('approved_at_manager')
                        ->where(fn ($a) => $a->whereNull('approval_status')->orWhere('approval_status', '!=', 'Rejected'))
                        ->whereNotIn('wo_status', ['Closed', 'Rejected']))
                    ->orWhere(fn ($parts) => $parts
                        ->whereIn('type', self::PARTS_TYPES)
                        ->where('wo_status', 'Parts Approved'));
            })
            ->when($exceptWorkorderId, fn ($q) => $q->where('id', '!=', $exceptWorkorderId))
            ->get()
            // Earlier claim wins; two claims in the same second are ranked by
            // id, so the answer never depends on which order asks.
            ->filter(function (Workorder $order) use ($approvedBefore, $exceptWorkorderId) {
                $claim = self::claimAt($order);
                if (! $claim) {
                    return false;
                }
                if (! $approvedBefore) {
                    return true;
                }
                $a = $claim->getTimestamp();
                $b = $approvedBefore->getTimestamp();

                return $a < $b || ($a === $b && $exceptWorkorderId && $order->id < $exceptWorkorderId);
            })
            ->values();

        $issued = SupplyMovement::whereIn('workorder_id', $orders->pluck('id'))
            ->whereIn('type', ['out', 'return'])
            ->selectRaw('workorder_id, supply_id, -SUM(qty) as issued')
            ->groupBy('workorder_id', 'supply_id')
            ->get()
            ->groupBy('workorder_id');

        $keys = Supply::whereNotNull('item_key')->get(['id', 'category', 'item_key'])
            ->mapWithKeys(fn ($s) => [$s->category . '|' . $s->item_key => $s->id])->all();

        $reserved = [];
        $holders = [];
        foreach ($orders as $order) {
            $orderIssued = ($issued[$order->id] ?? collect())->pluck('issued', 'supply_id');
            foreach (self::linesFor($order) as $id => $line) {
                $supplyId = $keys[$id] ?? null;
                if (! $supplyId) {
                    continue; // never stocked — nothing to hold
                }
                $remaining = $line['qty'] - max(0, (int) ($orderIssued[$supplyId] ?? 0));
                if ($remaining > 0) {
                    $reserved[$supplyId] = ($reserved[$supplyId] ?? 0) + $remaining;
                    $holders[$supplyId][$order->id] = $remaining;
                }
            }
        }

        self::$holders[$cacheKey] = $holders;

        return $cache[$cacheKey] = $reserved;
    }

    /** The Nova page of a work order — each type lives under its own resource. */
    public static function workorderUrl(?Workorder $wo): ?string
    {
        if (! $wo) {
            return null;
        }
        $resource = match ($wo->type) {
            'Supply'     => \App\Nova\SupplyWorkorder::class,
            'Corrective' => \App\Nova\CorrectiveWorkorder::class,
            'PPM'        => \App\Nova\PPMWorkorder::class,
            'Services'   => \App\Nova\ServicesWorkorder::class,
            default      => \App\Nova\Allworkorder::class,
        };

        return url(rtrim(config('nova.path'), '/') . '/resources/' . $resource::uriKey() . '/' . $wo->id);
    }

    /** @var array<string, array<int, array<int,int>>> per reserved() call: supply_id => [workorder id => qty] */
    private static array $holders = [];

    /**
     * Which orders are holding stock ahead of this one, per item
     * (supply_id => [workorder id => quantity]).
     */
    public static function heldAheadOf(Workorder $wo): array
    {
        $exceptId = $wo->exists ? $wo->id : null;
        $before = self::claimAt($wo);
        self::reserved($exceptId, $before);

        return self::$holders[$exceptId . '|' . ($before ? $before->format('U.u') : '')] ?? [];
    }

    /**
     * Every line of the order: asked for, already issued, still to issue, and
     * what the warehouse can give it — on hand, less what OTHER approved orders
     * are holding.
     *
     * @return array<int, array{supply_id:?int,name:string,requested:int,issued:int,remaining:int,on_hand:int,available:int,short:bool}>
     */
    public static function availability(Workorder $wo): array
    {
        if (! self::ready()) {
            return [];
        }

        $issued = self::issuedFor($wo);
        // First approved, first served: an approved order only yields to the
        // orders approved BEFORE it. One that is not approved yet has no claim
        // and yields to every approved order.
        $heldByOthers = self::reserved(
            $wo->exists ? $wo->id : null,
            self::claimAt($wo)
        );

        $holdersAhead = self::heldAheadOf($wo);

        $rows = [];
        foreach (self::linesFor($wo) as $line) {
            $supply = self::resolve($line, false);
            $onHand = (int) ($supply?->qty ?? 0);
            $done = $supply ? (int) ($issued[$supply->id] ?? 0) : 0;
            $remaining = max(0, $line['qty'] - $done);
            $available = max(0, $onHand - (int) ($supply ? ($heldByOthers[$supply->id] ?? 0) : 0));

            $ahead = $supply ? ($holdersAhead[$supply->id] ?? []) : [];

            $rows[] = [
                'supply_id' => $supply?->id,
                'name'      => $line['name_ar'] !== $line['name_en'] ? $line['name_ar'] . ' / ' . $line['name_en'] : $line['name_en'],
                'label'     => $line['name_ar'] ?: $line['name_en'],
                'requested' => $line['qty'],
                'issued'    => $done,
                'remaining' => $remaining,
                'on_hand'   => $onHand,
                'available' => $available,
                // Enough on the shelf, but an order approved earlier holds it.
                'held_back' => $remaining > $available && $remaining <= $onHand,
                'held_by'   => array_keys($ahead),
                // "Can the rest be handed over right now?" — against what is on
                // the shelf less what earlier-approved orders are holding.
                'short'     => $remaining > $available,
            ];
        }

        return $rows;
    }

    /** Has everything this order asked for left the warehouse? */
    public static function isDispensed(Workorder $wo): bool
    {
        $rows = self::availability($wo);

        return $rows !== [] && array_sum(array_column($rows, 'remaining')) === 0;
    }

    /** Has anything at all been issued to this order yet? */
    public static function isPartlyDispensed(Workorder $wo): bool
    {
        return array_sum(self::issuedFor($wo)) > 0;
    }

    /**
     * Why this order may not be closed right now, or null when it may.
     * Only ever blocks while enforcement is on.
     */
    public static function blockingMessage(Workorder $wo): ?string
    {
        if (! self::tracks($wo) || ! self::enforced()) {
            return null;
        }

        $short = array_filter(self::availability($wo), fn ($row) => $row['short']);
        if (! $short) {
            return null;
        }

        $parts = array_map(
            fn ($row) => $row['held_back']
                ? sprintf('%s (المتبقي %d — بالمخزن %d لكنه محجوز لأمر أقدم رقم %s)', $row['name'], $row['remaining'], $row['on_hand'], implode('، ', $row['held_by']))
                : sprintf('%s (المتبقي للصرف %d — بالمخزن %d)', $row['name'], $row['remaining'], $row['on_hand']),
            $short
        );

        return 'الكمية غير متوفرة في المخزن: ' . implode('، ', $parts)
            . ' / Not enough stock in the warehouse for this order.';
    }

    /**
     * "category|item_key" => quantity a NEW request could count on (on hand −
     * reserved), for the request form.
     */
    public static function stockMap(): array
    {
        if (! self::ready()) {
            return [];
        }

        $reserved = self::reserved();

        $map = [];
        foreach (Supply::whereNotNull('item_key')->get(['id', 'category', 'item_key', 'qty']) as $supply) {
            $map[$supply->category . '|' . $supply->item_key] = max(0, (int) $supply->qty - (int) ($reserved[$supply->id] ?? 0));
        }

        return $map;
    }

    /**
     * The lists the request form shipped with (database/seeders/data/
     * supply_catalog.json — taken from gas-items.js, the list requesters were
     * actually using). The same lists in SupplyWorkorder.php had drifted from
     * it: 27 printers and 19 consumables short. Falls back to those constants
     * if the file is missing.
     *
     * @return array{printers: array<int, array{name:string,cartridge:string,is_set:bool}>, consumables: array<string, string[]>}
     */
    public static function seedData(): array
    {
        $file = database_path('seeders/data/supply_catalog.json');
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (is_array($data) && ! empty($data['printers']) && ! empty($data['consumables'])) {
            return $data;
        }

        $printers = [];
        foreach (\App\Nova\SupplyWorkorder::PRINTER_CARTRIDGES as $name => $cartridge) {
            $printers[] = ['name' => $name, 'cartridge' => $cartridge, 'is_set' => stripos($cartridge, 'set') !== false];
        }

        return ['printers' => $printers, 'consumables' => \App\Nova\SupplyWorkorder::CONSUMABLE_INSTRUMENTS];
    }

    /**
     * Brings the database in line with the form's shipped lists, once, so that
     * switching the form over to the database changes nothing a requester sees:
     *  - every printer and item on the list exists;
     *  - a consumable row that is NOT on the list (left by the drifted PHP
     *    constants) is switched off, unless it has stock or history.
     * Idempotent. Items and printers the admin adds later are never touched.
     *
     * @return array{printers:int, items:int, hidden:int}
     */
    public static function syncCatalogWithSeed(): array
    {
        if (! self::ready() || ! Schema::hasTable('printer_models')) {
            return ['printers' => 0, 'items' => 0, 'hidden' => 0];
        }

        $seed = self::seedData();
        $printers = 0;

        foreach ($seed['printers'] as $printer) {
            $model = \App\Models\PrinterModel::firstOrNew(['name' => $printer['name']]);
            if (! $model->exists) {
                $model->fill(['cartridge' => $printer['cartridge'], 'is_set' => (bool) $printer['is_set'], 'active' => true])->save();
                $printers++;
            }
        }

        $items = self::seedCatalog();

        $listed = [];
        foreach ($seed['consumables'] as $instrument => $names) {
            foreach ($names as $name) {
                $listed[self::keyFor('consumable', $instrument, null, $name)] = true;
            }
        }

        $hidden = 0;
        foreach (Supply::where('category', 'consumable')->where('show', true)->get() as $supply) {
            if (isset($listed[$supply->item_key]) || (int) $supply->qty !== 0 || $supply->movements()->exists()) {
                continue;
            }
            // Only rows created by seeding are candidates: same minute as the
            // inventory migration, never edited since.
            if ($supply->created_at && $supply->updated_at && $supply->created_at->eq($supply->updated_at)) {
                $muted = self::$muted;
                self::$muted = true;
                try {
                    $supply->show = false;
                    $supply->save();
                } finally {
                    self::$muted = $muted;
                }
                $hidden++;
            }
        }

        return ['printers' => $printers, 'items' => $items, 'hidden' => $hidden];
    }

    /**
     * What the Supply request form offers, read from the database instead of
     * from lists written into the code: printers (printer_models) and the
     * gas / consumable / other items of the warehouse that are switched on.
     * Adding an item or a printer in Nova makes it requestable at once.
     *
     * Empty when the tables are not there yet — gas-items.js then falls back to
     * its built-in lists.
     */
    public static function catalog(): array
    {
        if (! self::ready()) {
            return [];
        }

        $catalog = ['gases' => [], 'other' => [], 'consumables' => [], 'printers' => []];

        $items = Supply::whereIn('category', ['gas', 'other', 'consumable'])
            ->where('show', true)
            ->orderBy('group_name')->orderBy('name_en')
            ->get(['category', 'group_name', 'name_en', 'name_ar']);

        foreach ($items as $item) {
            if ($item->category === 'gas') {
                // The request stores the English name (see linesFor()).
                $catalog['gases'][] = [
                    'value' => $item->name_en,
                    'label' => $item->name_ar && $item->name_ar !== $item->name_en ? $item->name_en . ' - ' . $item->name_ar : $item->name_en,
                ];
            } elseif ($item->category === 'other') {
                // "Other" items are stored under their Arabic name.
                $value = $item->name_ar ?: $item->name_en;
                $catalog['other'][] = [
                    'value' => $value,
                    'label' => $item->name_en && $item->name_en !== $value ? $value . ' / ' . $item->name_en : $value,
                ];
            } elseif ($item->group_name) {
                $catalog['consumables'][$item->group_name][] = $item->name_en;
            }
        }

        try {
            if (Schema::hasTable('printer_models')) {
                foreach (\App\Models\PrinterModel::where('active', true)->orderBy('name')->get() as $printer) {
                    $catalog['printers'][$printer->name] = ['ink' => $printer->cartridge, 'is_set' => (bool) $printer->is_set];
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Inventory catalogue: printers unavailable — ' . $e->getMessage());
        }

        return $catalog;
    }

    /**
     * Everything the warehouse did for one order, oldest first: the hold, the
     * stock requests raised for it, each issue / return, and what is still
     * owed. Shown under the order's workflow timeline and in its export.
     *
     * @return array<int, array{event:string, detail:string, by:string, at:?\DateTimeInterface, state:string}>
     */
    public static function eventsFor(Workorder $wo): array
    {
        if (! self::ready() || ! $wo->exists || ! self::tracks($wo)) {
            return [];
        }

        $lines = self::linesFor($wo);
        if (! $lines && ! SupplyMovement::where('workorder_id', $wo->id)->exists()) {
            return [];
        }

        $events = [];
        $units = array_sum(array_column($lines, 'qty'));

        // 1. the hold
        if ($lines && ($claim = self::claimAt($wo))) {
            $isParts = in_array($wo->type, self::PARTS_TYPES, true);
            $events[] = [
                'event'  => 'حجز الكمية بالمخزن / Stock reserved',
                'detail' => count($lines) . ' صنف — ' . $units . ' وحدة',
                'by'     => $isParts ? '-' : ($wo->approvedByManager->name ?? '-'),
                'at'     => $claim,
                'state'  => 'done',
            ];
        }

        // 2. stock requests raised for this order
        foreach (StockRequest::where('workorder_id', $wo->id)->with(['items.supply', 'requester', 'approver', 'receiver'])->orderBy('id')->get() as $request) {
            $what = $request->items->map(fn ($i) => (($i->supply?->name_ar ?: $i->supply?->name_en) ?? '—') . ' × ' . (int) $i->qty_requested)->implode('، ');
            $events[] = [
                'event'  => 'طلب مخزون رقم ' . $request->id . ' (نقص) / Stock request',
                'detail' => $what,
                'by'     => $request->requester->name ?? 'تلقائي / auto',
                'at'     => $request->created_at,
                'state'  => $request->status === 'received' ? 'done' : ($request->status === 'rejected' ? 'rejected' : 'pending'),
                'url'    => url(rtrim(config('nova.path'), '/') . '/resources/stock-requests/' . $request->id),
                'link'   => 'فتح الطلب / Open',
            ];
            if ($request->isOpen()) {
                $openRequestId = $request->id;
            }
            if ($request->approved_at && $request->status !== 'rejected') {
                $events[] = ['event' => 'اعتماد طلب المخزون رقم ' . $request->id . ' / Approved', 'detail' => '-', 'by' => $request->approver->name ?? '-', 'at' => $request->approved_at, 'state' => 'done'];
            }
            if ($request->status === 'rejected') {
                $events[] = ['event' => 'رفض طلب المخزون رقم ' . $request->id . ' / Rejected', 'detail' => (string) $request->note, 'by' => $request->approver->name ?? '-', 'at' => $request->approved_at, 'state' => 'rejected'];
            }
        }

        // 3. what actually moved
        $labels = [
            'out'    => 'صرف من المخزن / Issued',
            'return' => 'مرتجع للمخزن / Returned',
            'in'     => 'استلام بالمخزن / Received',
        ];
        // Movements made in one go (same kind, same person, same minute) are
        // one row with an item per line — not a row per item.
        $groups = [];
        foreach (SupplyMovement::where('workorder_id', $wo->id)->with(['supply', 'user'])->orderBy('id')->get() as $move) {
            $partial = $move->type === 'out' && $move->note && (str_contains($move->note, 'جزئي') || str_contains($move->note, 'صرف مباشر'));
            $fromRequest = $move->type === 'out' && $move->note && str_contains($move->note, 'طلب مخزون');
            $key = $move->type . '|' . ($partial ? 'p' : ($fromRequest ? 'r' : '')) . '|' . $move->user_id . '|' . $move->created_at?->format('Y-m-d H:i');

            $groups[$key] ??= [
                'event'  => ($labels[$move->type] ?? $move->type) . ($partial ? ' (جزئي)' : ($fromRequest ? ' (من طلب المخزون)' : '')),
                'lines'  => [],
                'by'     => $move->user->name ?? 'تلقائي / auto',
                'at'     => $move->created_at,
                'state'  => 'done',
            ];
            $groups[$key]['lines'][] = (($move->supply?->name_ar ?: $move->supply?->name_en) ?? '—') . ' × ' . abs((int) $move->qty)
                . ' (الرصيد بعدها ' . (int) $move->balance_after . ')';
        }
        foreach ($groups as $group) {
            $events[] = [
                'event'  => $group['event'],
                'detail' => implode('، ', $group['lines']),
                'by'     => $group['by'],
                'at'     => $group['at'],
                'state'  => 'done',
            ];
        }

        usort($events, fn ($a, $b) => ($a['at']?->getTimestamp() ?? PHP_INT_MAX) <=> ($b['at']?->getTimestamp() ?? PHP_INT_MAX));

        // 4. what is still owed
        $owed = array_filter(self::availability($wo), fn ($row) => $row['remaining'] > 0);
        if ($owed && ! in_array($wo->wo_status, ['Rejected'], true) && $wo->approval_status !== 'Rejected') {
            // Three different situations, three different things to do.
            $missing = array_filter($owed, fn ($row) => $row['remaining'] > $row['on_hand']);   // not on the shelf
            $held    = array_filter($owed, fn ($row) => $row['held_back']);                      // on the shelf, held for an older order
            $event = [
                'event'  => 'بانتظار الصرف من المخزن / Awaiting issue',
                'detail' => implode('، ', array_map(fn ($row) => $row['label'] . ' × ' . $row['remaining'] . ' (بالمخزن ' . $row['on_hand'] . ')', $owed)),
                'by'     => '-',
                'at'     => null,
                'state'  => $missing ? 'short' : 'pending',
            ];

            if ($missing) {
                if (! empty($openRequestId)) {
                    $event['hint'] = 'الكمية تُضاف للمخزن عند «استلام» طلب المخزون رقم ' . $openRequestId
                        . ' — من زر «استلام الكمية الناقصة للمخزن» أسفل هذه الصفحة أو من صفحة الطلب.';
                    $event['url'] = url(rtrim(config('nova.path'), '/') . '/resources/stock-requests/' . $openRequestId);
                    $event['link'] = 'فتح طلب المخزون رقم ' . $openRequestId;
                } else {
                    $event['hint'] = 'أضف الكمية من شاشة «المخزون»: حدّد الصنف ثم «إضافة كمية واردة للمخزن»، أو استورد الجرد.';
                    $event['url'] = url(rtrim(config('nova.path'), '/') . '/resources/supplies');
                    $event['link'] = 'فتح المخزون / Open inventory';
                }
            } elseif ($held) {
                $ids = array_values(array_unique(array_merge(...array_map(fn ($row) => $row['held_by'], array_values($held)))));
                $event['hint'] = 'الكمية موجودة بالمخزن ومحجوزة لأمر أقدم (رقم ' . implode(' و', $ids)
                    . '). الأدمن أو مدير المهندسين يقدر يصرفها لهذا الأمر الآن من زر «صرف من المخزن الآن» أو من شاشة «طلبات المخزون».';
            } else {
                $event['hint'] = 'الكمية متوفرة — تُصرف عند إغلاق الطلب، أو الآن من زر «صرف من المخزن الآن».';
            }

            $events[] = $event;
        }

        return $events;
    }

    // ─────────────────────────────────────────────────────────────
    // Movements
    // ─────────────────────────────────────────────────────────────

    /** Writes the ledger line for a balance that has ALREADY been saved. */
    public static function record(Supply $supply, int $delta, string $type, ?Workorder $wo = null, ?string $note = null): SupplyMovement
    {
        $movement = SupplyMovement::create([
            'supply_id'     => $supply->id,
            'type'          => $type,
            'qty'           => $delta,
            'balance_after' => (int) $supply->qty,
            'workorder_id'  => $wo?->id,
            'user_id'       => auth()->id(),
            'note'          => $note,
        ]);

        self::notifyIfLow($supply, (int) $supply->qty - $delta, $type);

        return $movement;
    }

    /**
     * Tells the admins when an item drops to its minimum level (or runs out).
     *
     * Fires only on the movement that CROSSES the line, so an item sitting
     * below its minimum does not notify again on every later issue. A
     * stocktake import is the admin setting hundreds of balances by hand — no
     * notification storm for that; the low-stock filter on the list covers it.
     */
    private static function notifyIfLow(Supply $supply, int $before, string $type): void
    {
        if (in_array($type, ['stocktake', 'opening'], true)) {
            return;
        }

        $after = (int) $supply->qty;
        $min = max(0, (int) $supply->min_qty);

        if (! ($before > $min && $after <= $min)) {
            return;
        }

        try {
            $name = $supply->name_ar ?: $supply->name_en;
            $message = $after <= 0
                ? "نفد من المخزن: {$name} / Out of stock: {$supply->name_en}"
                : "وصل للحد الأدنى: {$name} — المتوفر {$after} (الحد الأدنى {$min}) / Low stock: {$supply->name_en}";

            $admins = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'superadmin']))->get();

            foreach ($admins as $admin) {
                $admin->notify(
                    \Laravel\Nova\Notifications\NovaNotification::make()
                        ->message($message)
                        ->action('فتح الصنف / Open item', \Laravel\Nova\URL::remote(url(config('nova.path') . '/resources/supplies/' . $supply->id)))
                        ->icon('exclamation')
                        ->type($after <= 0 ? 'error' : 'warning')
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Inventory low-stock notification failed: ' . $e->getMessage());
        }
    }

    /** Changes a balance by $delta and writes the matching ledger line, atomically. */
    public static function move(Supply $supply, int $delta, string $type, ?Workorder $wo = null, ?string $note = null): ?SupplyMovement
    {
        if ($delta === 0) {
            return null;
        }

        return DB::transaction(function () use ($supply, $delta, $type, $wo, $note) {
            $locked = Supply::whereKey($supply->id)->lockForUpdate()->firstOrFail();
            $locked->qty = (int) $locked->qty + $delta;

            $muted = self::$muted;
            self::$muted = true;
            try {
                $locked->save();
            } finally {
                self::$muted = $muted;
            }

            $supply->qty = $locked->qty;

            return self::record($locked, $delta, $type, $wo, $note);
        });
    }

    /** Sets a balance to an absolute figure (stocktake). */
    public static function setQuantity(Supply $supply, int $quantity, string $type = 'stocktake', ?string $note = null): ?SupplyMovement
    {
        return self::move($supply, $quantity - (int) $supply->qty, $type, null, $note);
    }

    /**
     * Issues an order's items from the warehouse. Safe to call repeatedly: it
     * only ever issues what the order has not been given yet.
     *
     * $partial = false (closing): everything still owed leaves the warehouse.
     * $partial = true: only what is physically on hand is issued now; the rest
     * stays owed (and reserved) until stock arrives or the order closes.
     *
     * @return int total quantity issued by this call
     */
    /**
     * @param bool $partial  hand over only what the shelf holds, leave the rest owed
     * @param bool $override with $partial: take it even when an older order holds it
     *                       (the admin / engineer manager deciding who gets it first)
     */
    public static function dispense(Workorder $wo, bool $partial = false, bool $override = false): int
    {
        if (! self::ready() || ! self::tracks($wo)) {
            return 0;
        }

        $units = DB::transaction(function () use ($wo, $partial, $override) {
            $issued = self::issuedFor($wo);
            $total = 0;

            foreach (self::linesFor($wo) as $line) {
                $supply = self::resolve($line);
                $remaining = $line['qty'] - (int) ($issued[$supply->id] ?? 0);

                if ($partial) {
                    // What is on the shelf, less what earlier-approved orders hold.
                    $older = $override ? [] : self::reserved($wo->id, self::claimAt($wo));
                    $remaining = min($remaining, max(0, (int) $supply->fresh()->qty - (int) ($older[$supply->id] ?? 0)));
                }

                if ($remaining > 0) {
                    self::move($supply, -$remaining, 'out', $wo, $partial ? ($override ? 'صرف مباشر / issued now' : 'صرف جزئي / partial issue') : null);
                    $total += $remaining;
                }
            }

            return $total;
        });

        self::notifyIssued($wo, $units);

        return $units;
    }

    /** Tell the requester their order was handed stock. */
    private static function notifyIssued(Workorder $wo, int $units): void
    {
        if ($units <= 0 || self::$muted || ! $wo->user_id || (int) $wo->user_id === (int) auth()->id()) {
            return;
        }

        try {
            $done = self::isDispensed($wo->fresh() ?? $wo);
            $wo->user?->notify(
                \Laravel\Nova\Notifications\NovaNotification::make()
                    ->message($done
                        ? "تم صرف كامل أصناف أمر العمل رقم {$wo->id} من المخزن"
                        : "تم صرف {$units} وحدة لأمر العمل رقم {$wo->id} — الباقي عند توفره")
                    ->action('فتح أمر العمل', \Laravel\Nova\URL::remote(self::workorderUrl($wo)))
                    ->icon('check-circle')
                    ->type('success')
            );
        } catch (\Throwable $e) {
            Log::warning('Inventory issue notification failed for WO ' . $wo->id . ': ' . $e->getMessage());
        }
    }

    /** Tell the admins a stock request was opened (not the person who opened it). */
    public static function notifyStockRequest(StockRequest $request): void
    {
        if (self::$muted || $request->status !== 'pending') {
            return;
        }

        try {
            $message = $request->workorder_id
                ? "طلب مخزون جديد رقم {$request->id} — نقص لأمر العمل رقم {$request->workorder_id}"
                : "طلب مخزون جديد رقم {$request->id}";

            $admins = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'superadmin']))
                ->where('id', '!=', (int) auth()->id())->get();

            foreach ($admins as $admin) {
                $admin->notify(
                    \Laravel\Nova\Notifications\NovaNotification::make()
                        ->message($message)
                        ->action('فتح الطلب', \Laravel\Nova\URL::remote(url(rtrim(config('nova.path'), '/') . '/resources/stock-requests/' . $request->id)))
                        ->icon('shopping-cart')
                        ->type('warning')
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Stock request notification failed: ' . $e->getMessage());
        }
    }

    /** Puts back whatever a reopened order had taken. */
    public static function restore(Workorder $wo): void
    {
        if (! self::ready() || ! self::tracks($wo)) {
            return;
        }

        $taken = array_filter(self::issuedFor($wo));

        DB::transaction(function () use ($taken, $wo) {
            foreach ($taken as $supplyId => $qty) {
                if ($supply = Supply::find($supplyId)) {
                    self::move($supply, (int) $qty, 'return', $wo, 'إعادة فتح الطلب / order reopened');
                }
            }
        });
    }

    // ─────────────────────────────────────────────────────────────
    // Replenishment requests (طلبات المخزون)
    // ─────────────────────────────────────────────────────────────

    /**
     * Raises a replenishment request for whatever this work order needs that
     * the warehouse cannot cover — one line per short item, for the shortfall.
     * A work order has at most one open request; its lines are refreshed
     * rather than duplicated when the order is edited.
     */
    public static function requestShortages(Workorder $wo): ?StockRequest
    {
        if (! self::ready() || ! self::tracks($wo) || self::isDispensed($wo)) {
            return null;
        }

        // Short = still to issue, less what the warehouse can give THIS order
        // (on hand minus what other approved orders are already holding).
        $issued = self::issuedFor($wo);
        $heldByOthers = self::reserved($wo->exists ? $wo->id : null, self::claimAt($wo));

        $short = [];
        foreach (self::linesFor($wo) as $line) {
            $supply = self::resolve($line);
            $remaining = $line['qty'] - (int) ($issued[$supply->id] ?? 0);
            $available = max(0, (int) $supply->qty - (int) ($heldByOthers[$supply->id] ?? 0));
            if ($remaining - $available > 0) {
                $short[$supply->id] = $remaining - $available;
            }
        }

        $open = StockRequest::where('workorder_id', $wo->id)->where('status', 'pending')->first();

        if (! $short) {
            return $open;
        }

        return DB::transaction(function () use ($wo, $short, $open) {
            $request = $open ?: StockRequest::create([
                'status'       => 'pending',
                'workorder_id' => $wo->id,
                'requested_by' => auth()->id(),
                'note'         => 'تلقائي: نقص في المخزون لأمر العمل رقم ' . $wo->id . ' / auto: shortage for work order ' . $wo->id,
            ]);

            $request->items()->delete();
            foreach ($short as $supplyId => $qty) {
                $request->items()->create(['supply_id' => $supplyId, 'qty_requested' => $qty]);
            }

            return $request;
        });
    }

    /**
     * Raises a manual replenishment request.
     *
     * @param array<int,int> $quantities supply_id => quantity
     */
    public static function requestItems(array $quantities, ?string $note = null): ?StockRequest
    {
        $quantities = array_filter($quantities, fn ($qty) => (int) $qty > 0);
        if (! self::ready() || ! $quantities) {
            return null;
        }

        return DB::transaction(function () use ($quantities, $note) {
            $request = StockRequest::create([
                'status'       => 'pending',
                'requested_by' => auth()->id(),
                'note'         => $note,
            ]);

            foreach ($quantities as $supplyId => $qty) {
                $request->items()->create(['supply_id' => $supplyId, 'qty_requested' => (int) $qty]);
            }

            return $request;
        });
    }

    /** Books a request's lines into the warehouse and marks it received. */
    public static function receiveRequest(StockRequest $request): void
    {
        if ($request->status === 'received' || $request->status === 'rejected') {
            return;
        }

        $given = 0;

        DB::transaction(function () use ($request, &$given) {
            $workorder = $request->workorder;
            // Bought for this order: it goes to this order. Without this, an
            // older open order's reservation could take part of the delivery
            // and leave the order it was bought for still short.
            $earmark = $workorder && self::tracks($workorder)
                && $workorder->approval_status !== 'Rejected'
                && ! in_array($workorder->wo_status, ['Closed', 'Rejected'], true);
            $owed = [];
            if ($earmark) {
                $issued = self::issuedFor($workorder);
                foreach (self::linesFor($workorder) as $line) {
                    if ($supply = self::resolve($line, false)) {
                        $owed[$supply->id] = max(0, $line['qty'] - (int) ($issued[$supply->id] ?? 0));
                    }
                }
            }

            foreach ($request->items()->with('supply')->get() as $item) {
                $qty = (int) ($item->qty_received ?? $item->qty_requested);
                if ($item->supply && $qty > 0) {
                    $note = 'طلب مخزون رقم ' . $request->id . ' / stock request #' . $request->id;
                    self::move($item->supply, $qty, 'in', $workorder, $note);

                    $give = min($qty, (int) ($owed[$item->supply_id] ?? 0));
                    if ($give > 0) {
                        self::move($item->supply->fresh(), -$give, 'out', $workorder, 'صرف من ' . $note);
                        $given += $give;
                    }
                }
                $item->update(['qty_received' => $qty]);
            }

            $request->update([
                'status'      => 'received',
                'received_by' => auth()->id(),
                'received_at' => now(),
                'approved_by' => $request->approved_by ?: auth()->id(),
                'approved_at' => $request->approved_at ?: now(),
            ]);
        });

        if ($given > 0 && $request->workorder) {
            self::notifyIssued($request->workorder, $given);
        }
    }

    /**
     * Folds every PENDING replenishment request into one purchase list — a
     * line per item, quantities added up — so the buyer deals with one request
     * instead of one per work order. Returns null when there are fewer than two.
     */
    public static function consolidateRequests(): ?StockRequest
    {
        if (! self::ready()) {
            return null;
        }

        $pending = StockRequest::where('status', 'pending')->with('items')->orderBy('id')->get();
        if ($pending->count() < 2) {
            return null;
        }

        return DB::transaction(function () use ($pending) {
            $totals = [];
            foreach ($pending as $request) {
                foreach ($request->items as $item) {
                    $totals[$item->supply_id] = ($totals[$item->supply_id] ?? 0) + (int) $item->qty_requested;
                }
            }

            $workorders = $pending->pluck('workorder_id')->filter()->unique()->values();

            $merged = StockRequest::create([
                'status'       => 'pending',
                'requested_by' => auth()->id(),
                'note'         => 'طلب مجمّع من ' . $pending->count() . ' طلب'
                    . ($workorders->isNotEmpty() ? ' — أوامر العمل: ' . $workorders->implode('، ') : '')
                    . ' / consolidated from requests #' . $pending->pluck('id')->implode(', #'),
            ]);

            foreach ($totals as $supplyId => $qty) {
                $merged->items()->create(['supply_id' => $supplyId, 'qty_requested' => $qty]);
            }

            StockRequest::whereIn('id', $pending->pluck('id'))->delete();

            return $merged;
        });
    }

    /**
     * Average monthly consumption per item (supply_id => units/month), from
     * the Supply work orders CLOSED over the last $months months.
     */
    public static function monthlyConsumption(int $months = 6): array
    {
        if (! self::ready()) {
            return [];
        }

        $months = max(1, $months);
        $keys = Supply::whereNotNull('item_key')->get(['id', 'category', 'item_key'])
            ->mapWithKeys(fn ($s) => [$s->category . '|' . $s->item_key => $s->id])->all();

        $totals = [];
        Workorder::where('type', 'Supply')
            ->where('wo_status', 'Closed')
            ->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'Rejected'))
            ->where('closed_at', '>=', now()->subMonths($months))
            ->chunkById(200, function ($orders) use (&$totals, $keys) {
                foreach ($orders as $order) {
                    foreach (self::linesFor($order) as $id => $line) {
                        if (isset($keys[$id])) {
                            $totals[$keys[$id]] = ($totals[$keys[$id]] ?? 0) + $line['qty'];
                        }
                    }
                }
            });

        return array_map(fn ($total) => round($total / $months, 2), $totals);
    }

    /**
     * Sets min_qty from real consumption: (monthly average × months of cover),
     * rounded up. Items with no consumption in the window are left alone.
     *
     * @return int items changed
     */
    public static function applySuggestedMinimums(int $months = 6, float $coverMonths = 1, bool $overwrite = false): int
    {
        $changed = 0;

        foreach (self::monthlyConsumption($months) as $supplyId => $monthly) {
            $suggested = (int) ceil($monthly * $coverMonths);
            $supply = Supply::find($supplyId);

            if (! $supply || $suggested <= 0 || (! $overwrite && (int) $supply->min_qty > 0) || (int) $supply->min_qty === $suggested) {
                continue;
            }

            $muted = self::$muted;
            self::$muted = true;
            try {
                $supply->min_qty = $suggested;
                $supply->save();
            } finally {
                self::$muted = $muted;
            }
            $changed++;
        }

        return $changed;
    }

    // ─────────────────────────────────────────────────────────────
    // Catalogue
    // ─────────────────────────────────────────────────────────────

    /**
     * Makes sure every item the request form can offer has a warehouse row
     * (quantity 0 until the admin imports the real figures). Idempotent.
     *
     * @return int rows created
     */
    public static function seedCatalog(): int
    {
        if (! self::ready()) {
            return 0;
        }

        $lines = [];

        $seed = self::seedData();

        // printer => cartridge. Many printers share one cartridge.
        foreach (array_unique(array_column($seed['printers'], 'cartridge')) as $ink) {
            $ink = trim((string) $ink);
            if ($ink === '') {
                continue;
            }
            // A colour set is stocked per colour; a single cartridge is black.
            $colors = stripos($ink, 'set') !== false ? array_keys(self::INK_COLORS) : ['black'];
            foreach ($colors as $color) {
                $lines[] = ['ink', $ink, $color, self::inkName($ink, $color, 'en'), self::inkName($ink, $color, 'ar')];
            }
        }

        foreach (self::GASES as $gas => $arabic) {
            $lines[] = ['gas', null, null, $gas, $arabic];
        }

        foreach ($seed['consumables'] as $instrument => $items) {
            foreach ($items as $name) {
                $lines[] = ['consumable', $instrument, null, $name, $name];
            }
        }

        foreach (self::OTHER_ITEMS as $arabic => $english) {
            $lines[] = ['other', null, null, $english, $arabic];
        }

        $existing = Supply::whereNotNull('item_key')->get(['category', 'item_key'])
            ->mapWithKeys(fn ($s) => [$s->category . '|' . $s->item_key => true])->all();

        $created = 0;
        foreach ($lines as [$category, $group, $variant, $nameEn, $nameAr]) {
            $key = self::keyFor($category, $group, $variant, $nameEn, $nameAr);
            if (isset($existing[$category . '|' . $key])) {
                continue;
            }
            $existing[$category . '|' . $key] = true;

            self::createItem([
                'category'   => $category,
                'item_key'   => $key,
                'group_name' => $group,
                'variant'    => $variant,
                'name_en'    => mb_substr($nameEn, 0, 255),
                'name_ar'    => mb_substr($nameAr, 0, 255),
            ]);
            $created++;
        }

        return $created;
    }
}
