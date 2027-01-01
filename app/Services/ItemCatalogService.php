<?php

namespace OGame\Services;

use OGame\Enums\CharacterClass;

/**
 * Authoritative catalog of shop and inventory items backed by local icon assets.
 * Preserves classic OGame 5-category sidebar hashes while including all 84
 * local-icon items plus 3 disabled Buddy Item placeholders.
 */
class ItemCatalogService
{
    public const CATEGORY_SPECIAL_OFFERS = 'c18170d3125b9941ef3a86bd28dded7bf2066a6a';
    public const CATEGORY_ALL = 'd8d49c315fa620d9c7f1f19963970dea59a0e3be';
    public const CATEGORY_RESOURCES = 'e71139e15ee5b6f472e2c68a97aa4bae9c80e9da';
    public const CATEGORY_BUDDY_ITEMS = 'cccaafe693a53e8d1e791f06327974539da5978f';
    public const CATEGORY_CONSTRUCTION = 'dc9ec90e5a2163cc063b8bb3e9fe392782f565c8';

    private const DURATION_7D = 604800;
    private const DURATION_30D = 2592000;
    private const DURATION_90D = 7776000;

    /**
     * Memoized catalog keyed by 40-char SHA-1 item ref.
     *
     * @var array<string, array<string, mixed>>|null
     */
    private array|null $catalog = null;

    /**
     * Return all shop items keyed by ref.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        if ($this->catalog === null) {
            $items = [];
            foreach ($this->buildDefinitions() as $definition) {
                $items[$definition['ref']] = $definition;
            }
            $this->catalog = $items;
        }

        return $this->catalog;
    }

    /**
     * Find a single item definition by ref.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $ref): array|null
    {
        return $this->all()[$ref] ?? null;
    }

    /**
     * Return the 5 classic sidebar category definitions in display order.
     *
     * @return array<int, array{rel: string, label_key: string, in_shop: bool, in_inventory: bool}>
     */
    public function getCategories(): array
    {
        return [
            [
                'rel' => self::CATEGORY_SPECIAL_OFFERS,
                'label_key' => 't_ingame.shop.category_special_offers',
                'in_shop' => true,
                'in_inventory' => false,
            ],
            [
                'rel' => self::CATEGORY_ALL,
                'label_key' => 't_ingame.shop.category_all',
                'in_shop' => true,
                'in_inventory' => true,
            ],
            [
                'rel' => self::CATEGORY_RESOURCES,
                'label_key' => 't_ingame.shop.category_resources',
                'in_shop' => true,
                'in_inventory' => true,
            ],
            [
                'rel' => self::CATEGORY_BUDDY_ITEMS,
                'label_key' => 't_ingame.shop.category_buddy_items',
                'in_shop' => true,
                'in_inventory' => true,
            ],
            [
                'rel' => self::CATEGORY_CONSTRUCTION,
                'label_key' => 't_ingame.shop.category_construction',
                'in_shop' => true,
                'in_inventory' => true,
            ],
        ];
    }

    /**
     * Return per-category display ordering map expected by inventoryObj.item_orders.
     *
     * @return array<string, array<string, int>>
     */
    public function getItemOrders(): array
    {
        $orders = [
            self::CATEGORY_SPECIAL_OFFERS => [],
            self::CATEGORY_ALL => [],
            self::CATEGORY_RESOURCES => [],
            self::CATEGORY_BUDDY_ITEMS => [],
            self::CATEGORY_CONSTRUCTION => [],
        ];

        $counters = [
            self::CATEGORY_SPECIAL_OFFERS => 0,
            self::CATEGORY_ALL => 0,
            self::CATEGORY_RESOURCES => 0,
            self::CATEGORY_BUDDY_ITEMS => 0,
            self::CATEGORY_CONSTRUCTION => 0,
        ];

        foreach ($this->all() as $ref => $item) {
            foreach ($item['categories'] as $categoryHash) {
                $orders[$categoryHash][$ref] = $counters[$categoryHash];
                $counters[$categoryHash]++;
            }
        }

        return $orders;
    }

    /**
     * Return numeric rank for comparing item tiers during upgrades.
     */
    public function getTierRank(string $tier): int
    {
        return match ($tier) {
            'bronze' => 1,
            'silver' => 2,
            'gold' => 3,
            'platinum' => 4,
            default => 0,
        };
    }

    /**
     * Build the full static catalog definitions.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildDefinitions(): array
    {
        return [
            // ── KRAKEN / DETROID / NEWTRON (9 items, public/img/icons/) ─────────────
            $this->makeSpeedup('929d5e15709cc51a4500de4499e19763c879f7f7', 'kraken', 'gold', 'rare', 21600, '6h', 7000, '40a1644e104985a3e72da28b76069197128f9fb5'),
            $this->makeSpeedup('0968999df2fe956aa4a07aea74921f860af7d97f', 'detroid', 'gold', 'rare', 21600, '6h', 7000, '55d4b1750985e4843023d7d0acd2b9bafb15f0b7'),
            $this->makeSpeedup('8a4f9e8309e1078f7f5ced47d558d30ae15b4a1b', 'newtron', 'gold', 'rare', 21600, '6h', 7000, 'd949732b01a7f7f6d92e814f2de99479a324e1e3'),
            $this->makeSpeedup('4a58d4978bbe24e3efb3b0248e21b3b4b1bfbd8a', 'kraken', 'silver', 'uncommon', 7200, '2h', 2500, '1ee55efe00bb03743ca031a9eaa1374bb936d863'),
            $this->makeSpeedup('27cbcd52f16693023cb966e5026d8a1efbbfc0f9', 'detroid', 'silver', 'uncommon', 7200, '2h', 2500, 'd0b8fb3d307b815b3182f3872e8eab654fe677df'),
            $this->makeSpeedup('d26f4dab76fdc5296e3ebec11a1e1d2558c713ea', 'newtron', 'silver', 'uncommon', 7200, '2h', 2500, 'a92734028d1bf2e75c5c25ae134b4d298a5ca36e'),
            $this->makeSpeedup('40f6c78e11be01ad3389b7dccd6ab8efa9347f3c', 'kraken', 'bronze', 'common', 1800, '30m', 700, '98629d11293c9f2703592ed0314d99f320f45845'),
            $this->makeSpeedup('d3d541ecc23e4daa0c698e44c32f04afd2037d84', 'detroid', 'bronze', 'common', 1800, '30m', 700, '56724c3a1dcae8036bb172f0be833a6f9a28bc27'),
            $this->makeSpeedup('da4a2a1bb9afd410be07bc9736d87f1c8059e66d', 'newtron', 'bronze', 'common', 1800, '30m', 700, '4bc4327a3fd508b5da84267e2cfd58d47f9e4dcb'),

            // ── Resource Packs (4 items, public/img/icons/items/) ───────────────────
            $this->makeResourcePack('c1d0232604872f899ea15a9772baf76880f55c5f', 'complete_resource_pack', 'all', 360000, '18145145a76b71f151ba97b7c17891a5389ceeb5'),
            $this->makeResourcePack('859d82d316b83848f7365d21949b3e1e63c7841f', 'metal_pack', 'metal', 60000, '0bd67f2ea31a389bfd33629b4e611e9261597c81'),
            $this->makeResourcePack('bb2f6843226ef598f0b567b92c51b283de90aa48', 'crystal_pack', 'crystal', 120000, 'c48c8ca23fb22d8860962109799a1f2e0285a64e'),
            $this->makeResourcePack('cb72ed207dd871832a850ee29f1c1f83aa3f4f36', 'deuterium_pack', 'deuterium', 180000, 'c7e79db86d95d22b033627c706cb47d9342f5ec1'),

            // ── Metal Boosters (9 items: 7d / 30d / 90d × Platinum / Gold / Silver) ─
            $this->makeBooster('a83cfdc15b8dba27c82962d57e50d8101d263cfb', 'metal_booster', 'platinum', 'epic', 40, self::DURATION_7D, 'duration_7d', 30000, '34752e40512a574a74464006d326bd6aebecb1f1'),
            $this->makeBooster('05294270032e5dc968672425ab5611998c409166', 'metal_booster', 'gold', 'rare', 30, self::DURATION_7D, 'duration_7d', 20000, '3d0e872a750a6dae2f2a5a7011ec79794bb0e676'),
            $this->makeBooster('ba85cc2b8a5d986bbfba6954e2164ef71af95d4a', 'metal_booster', 'silver', 'uncommon', 20, self::DURATION_7D, 'duration_7d', 7500, 'db8f26a29991086cadd9db7deff044d89cd47dea'),
            $this->makeBooster('c690f492cffe5f9f2952337e8eed307a8a62d6cf', 'metal_booster', 'platinum', 'epic', 40, self::DURATION_30D, 'duration_30d', 110000, 'ff1ad1a6d5879cb0ea720199c9eb6518584f0922'),
            $this->makeBooster('6fecb993169fe918d9c63cd37a2e541cc067664e', 'metal_booster', 'gold', 'rare', 30, self::DURATION_30D, 'duration_30d', 75000, 'eacc8d23eef74f5dd4b91b99a654e0d63450fa07'),
            $this->makeBooster('742743b3b0ae1f0b8a1e01921042810b58f12f39', 'metal_booster', 'silver', 'uncommon', 20, self::DURATION_30D, 'duration_30d', 28000, '2bd0b5df51b77a3cb65d01568171cb991e047ac5'),
            $this->makeBooster('ca7f903a65467b70411e513b0920d66c417aa3a2', 'metal_booster', 'platinum', 'epic', 40, self::DURATION_90D, 'duration_90d', 300000, 'ff96652e498d26f8d2621b0599808860f11ee31c'),
            $this->makeBooster('21c1a65ca6aecf54ffafb94c01d0c60d821b325d', 'metal_booster', 'gold', 'rare', 30, self::DURATION_90D, 'duration_90d', 200000, 'b5ed0c10e3396c3cbab4dff2a778e2676f7b936a'),
            $this->makeBooster('6f44dcd2bd84875527abba69158b4e976c308bbc', 'metal_booster', 'silver', 'uncommon', 20, self::DURATION_90D, 'duration_90d', 80000, '6b4ea2ced99211b1b9f0b84fb8a312f0f053a366'),

            // ── Crystal Boosters (9 items) ──────────────────────────────────────────
            $this->makeBooster('35d96e441c21ef112a84c618934d9d0f026998fd', 'crystal_booster', 'platinum', 'epic', 40, self::DURATION_7D, 'duration_7d', 30000, '9952055cf47d116eedeec429a469b61abdf6ce72'),
            $this->makeBooster('118d34e685b5d1472267696d1010a393a59aed03', 'crystal_booster', 'gold', 'rare', 30, self::DURATION_7D, 'duration_7d', 20000, 'bdb4508609de1df58bf4a6108fff73078c89f777'),
            $this->makeBooster('422db99aac4ec594d483d8ef7faadc5d40d6f7d3', 'crystal_booster', 'silver', 'uncommon', 20, self::DURATION_7D, 'duration_7d', 7500, '6e1d20e739c143784d10e58ddb4c50c52122a40a'),
            $this->makeBooster('6bf45fcba8a6a68158273d04a924452eca75cf39', 'crystal_booster', 'platinum', 'epic', 40, self::DURATION_30D, 'duration_30d', 110000, 'd4e203516d95ae28081a3d985818e2df5a2475d4'),
            $this->makeBooster('36fb611e71d42014f5ebd0aa5a52bc0c81a0c1cb', 'crystal_booster', 'gold', 'rare', 30, self::DURATION_30D, 'duration_30d', 75000, '5b84505319073e6b71900cfd059657750317ae23'),
            $this->makeBooster('5b69663e3ba09a1fe77cf72c5094e246cfe954d6', 'crystal_booster', 'silver', 'uncommon', 20, self::DURATION_30D, 'duration_30d', 28000, '4cb9628975e286b2cf4949ef4d216bccc1813a77'),
            $this->makeBooster('7c2edf40c5cd54ad11c6439398b83020c0a7a6be', 'crystal_booster', 'platinum', 'epic', 40, self::DURATION_90D, 'duration_90d', 300000, '5a16b583800c72b8eef5585fd5aa0bbd8e5c2c0f'),
            $this->makeBooster('d45f00e8b909f5293a83df4f369737ea7d69c684', 'crystal_booster', 'gold', 'rare', 30, self::DURATION_90D, 'duration_90d', 200000, 'efdf5966695a147aaa26442f811346e8b749ec6d'),
            $this->makeBooster('04d8afd5936976e32ce894b765ea8bd168aa07ef', 'crystal_booster', 'silver', 'uncommon', 20, self::DURATION_90D, 'duration_90d', 80000, '23f7d50e917ed39c5b755b95786e8cf4c4141279'),

            // ── Deuterium Boosters (9 items) ────────────────────────────────────────
            $this->makeBooster('4b51d903560edd102467b110586000bd64fdb954', 'deuterium_booster', 'platinum', 'epic', 40, self::DURATION_7D, 'duration_7d', 30000, '2d1d4247ba12a3185bfd423023b7b551cf841ac3'),
            $this->makeBooster('5560a1580a0330e8aadf05cb5bfe6bc3200406e2', 'deuterium_booster', 'gold', 'rare', 30, self::DURATION_7D, 'duration_7d', 20000, 'd52a66ed7b32cf220746cc3618a885876fce520e'),
            $this->makeBooster('e4b78acddfa6fd0234bcb814b676271898b0dbb3', 'deuterium_booster', 'silver', 'uncommon', 20, self::DURATION_7D, 'duration_7d', 7500, '7d3064415ec1a60100db024471fb0c1fa8ab3726'),
            $this->makeBooster('620f779dbffa1011aded69b091239727910a3d03', 'deuterium_booster', 'platinum', 'epic', 40, self::DURATION_30D, 'duration_30d', 110000, '8245a9d21fb27088b25d48ae024e9382fcea1448'),
            $this->makeBooster('300493ddc756869578cb2888a3a1bc0c3c66765f', 'deuterium_booster', 'gold', 'rare', 30, self::DURATION_30D, 'duration_30d', 75000, 'b5d2db0f5428b76ce91a51daea5959426053e973'),
            $this->makeBooster('26416a3cdb94613844b1d3ca78b9057fd6ae9b15', 'deuterium_booster', 'silver', 'uncommon', 20, self::DURATION_30D, 'duration_30d', 28000, '7c48195115d4b4c97ac5b651b0cd766463631b7a'),
            $this->makeBooster('831c3ea8d868eb3601536f4d5e768842988a1ba9', 'deuterium_booster', 'platinum', 'epic', 40, self::DURATION_90D, 'duration_90d', 300000, '55a877e91716da736ccec66817e611a61c9a1e4a'),
            $this->makeBooster('dc5896bed3311434224d511fa7ced6fdbe41b4e8', 'deuterium_booster', 'gold', 'rare', 30, self::DURATION_90D, 'duration_90d', 200000, 'b4abecddc518baa61d2f2004687cfbd89d34e7c7'),
            $this->makeBooster('6f0952a919fd2ab9c009e9ccd83c1745f98f758f', 'deuterium_booster', 'silver', 'uncommon', 20, self::DURATION_90D, 'duration_90d', 80000, 'c7850b988587f08689f6d2d8e579bfde146525dd'),

            // ── Energy Boosters (9 items) ───────────────────────────────────────────
            $this->makeBooster('77c36199102e074dca46f5f26ef57ce824d044dd', 'energy_booster', 'platinum', 'epic', 80, self::DURATION_7D, 'duration_7d', 30000, 'a09b4c480b8b6971d73cc6d5102e4c2d217f51aa'),
            $this->makeBooster('55b52cbfb148ec80cd4e5b0580f7bed01149d643', 'energy_booster', 'gold', 'rare', 60, self::DURATION_7D, 'duration_7d', 20000, '8c59dc4096d4cbddfc83a3a29ed6a64fa4696388'),
            $this->makeBooster('c2bad58fcec374d709099d11d0549e59ea7e233e', 'energy_booster', 'silver', 'uncommon', 40, self::DURATION_7D, 'duration_7d', 7500, '78277dabf424cfe6d902fcb67c10d7a81686a51f'),
            $this->makeBooster('dfe86378f8c3d7f3ee0790ea64603bc44e83ca47', 'energy_booster', 'platinum', 'epic', 80, self::DURATION_30D, 'duration_30d', 110000, '9d13f9cd483fe22e01f33ada7511677fa8556e4e'),
            $this->makeBooster('4fa9a2273ee446284d5177fd9d60a22de01e932b', 'energy_booster', 'gold', 'rare', 60, self::DURATION_30D, 'duration_30d', 75000, '76bc563f528108c6d65b8f3a75789d929e2eae2b'),
            $this->makeBooster('bedd248aaf288c27e9351cfacfa6be03f1dbb898', 'energy_booster', 'silver', 'uncommon', 40, self::DURATION_30D, 'duration_30d', 28000, '009ba047272acf73dfacca91dbef8e9c3b8d5a29'),
            $this->makeBooster('c39aa972a971e94b1d9b4d7a8f734b3d8be12534', 'energy_booster', 'platinum', 'epic', 80, self::DURATION_90D, 'duration_90d', 300000, 'b1013d0e9eea34419d4b2acd05c4adcd15868417'),
            $this->makeBooster('5ad783dcfce3655ef97b36197425718a0dad6b66', 'energy_booster', 'gold', 'rare', 60, self::DURATION_90D, 'duration_90d', 200000, 'e7153f5de2c83321c908c2c3fcb76fb874547b5d'),
            $this->makeBooster('e05aa5b9e3df5be3857b43da8403eafbf5ad3b96', 'energy_booster', 'silver', 'uncommon', 40, self::DURATION_90D, 'duration_90d', 80000, '0b9e7bcf137a106982345e37a33127400e201ffa'),

            // ── Planet Fields (4 items, permanent, planet-only) ─────────────────────
            $this->makeFields('f3d9b82e10f2e969209c1a5ad7d22181c703bb36', 'planet_fields', 'platinum', 'epic', 20, 350000, '9771e15c04acfadc55cbd513efc8235ccfe5205d', false),
            $this->makeFields('04e58444d6d0beb57b3e998edc34c60f8318825a', 'planet_fields', 'gold', 'rare', 15, 300000, 'ddc59021e1e5cec24be946c7f2dcc55721a540fa', false),
            $this->makeFields('0e41524dc46225dca21c9119f2fb735fd7ea5cb3', 'planet_fields', 'silver', 'uncommon', 9, 150000, '67c8a380625953698ae109c3af85075419c8fe36', false),
            $this->makeFields('16768164989dffd819a373613b5e1a52e226a5b0', 'planet_fields', 'bronze', 'common', 4, 75000, '34b21de1e58cdcfe271ac19798c6a877dfd7bc16', false),

            // ── Lunar Fields (4 items, permanent, moon-only) ────────────────────────
            $this->makeFields('8a426241572b2fea57844acd99bc326fe40e35cf', 'lunar_fields', 'platinum', 'epic', 8, 130000, 'd25f5ba50e9b154aba44bd5616019450b9165b4a', true),
            $this->makeFields('05ee9654bd11a261f1ff0e5d0e49121b5e7e4401', 'lunar_fields', 'gold', 'rare', 6, 100000, '5dbf1cc479110bc65469477c127b81870e4af9a2', true),
            $this->makeFields('c21ff33ba8f0a7eadb6b7d1135763366f0c4b8bf', 'lunar_fields', 'silver', 'uncommon', 4, 50000, 'f3c070b68fcc9a9fb5189056cfcbc657daafe34e', true),
            $this->makeFields('be67e009a5894f19bbf3b0c9d9b072d49040a2cc', 'lunar_fields', 'bronze', 'common', 2, 30000, 'fc59d4cb4bb28d6b9f43a8dd8bdd8ff9bb36674c', true),

            // ── Expedition Slots (9 items, account-wide) ────────────────────────────
            $this->makeSlotBooster('9336b9f29d36e3f69b0619c9523d8bec5e09ab8e', 'expedition_slots', 'gold', 'rare', 3, self::DURATION_7D, 'duration_7d', 45000, 'ea4ec7669692e5b91dde58fc5fa606b7e1f22578'),
            $this->makeSlotBooster('b2bc9789df7c1ef5e058f72d61380b696dde54e8', 'expedition_slots', 'silver', 'uncommon', 2, self::DURATION_7D, 'duration_7d', 30000, 'dbaa137369a212345f0ab33e18f8bb2335f9bedf'),
            $this->makeSlotBooster('e54ecc0416d6e96b4165f24238b03a1b32c1df47', 'expedition_slots', 'bronze', 'common', 1, self::DURATION_7D, 'duration_7d', 15000, '40224d1fb7b7d7a244b2f40d3cf281dcf484cfd3'),
            $this->makeSlotBooster('fd7d35e73d0e09e83e30812b738ef966ea9ef790', 'expedition_slots', 'gold', 'rare', 3, self::DURATION_30D, 'duration_30d', 168750, '1ba0e8436af518f0014af352af7d20c8d174fb53'),
            $this->makeSlotBooster('31a504be1195149a3bef05b9cc6e3af185d24ef2', 'expedition_slots', 'silver', 'uncommon', 2, self::DURATION_30D, 'duration_30d', 112500, '2f3ee731849024bfef85eb8c7389bb65e8f6be61'),
            $this->makeSlotBooster('8c1f6c6849d1a5e4d9de6ae9bb1b861f6f7b5d4d', 'expedition_slots', 'bronze', 'common', 1, self::DURATION_30D, 'duration_30d', 56250, 'a59682857b7a632c4bef319f0ef79f0c3bdba5c9'),
            $this->makeSlotBooster('540410439514ac09363c5c47cf47117a8b8ae79a', 'expedition_slots', 'gold', 'rare', 3, self::DURATION_90D, 'duration_90d', 472500, 'aede22854d3e8e46cb93dad726ad2b7edf9d235f'),
            $this->makeSlotBooster('4f6f941bbf2a8527b0424b3ad11014502d8f4fb8', 'expedition_slots', 'silver', 'uncommon', 2, self::DURATION_90D, 'duration_90d', 315000, '4d5123202c051020a7341d2ea3599b4869945319'),
            $this->makeSlotBooster('a5784c685c0e1e6111d9c18aeaf80af2e0777ab4', 'expedition_slots', 'bronze', 'common', 1, self::DURATION_90D, 'duration_90d', 157500, 'dcd22251b799c72a98bf4c425166335165f95a9f'),

            // ── Fleet Slots (9 items, account-wide) ─────────────────────────────────
            $this->makeSlotBooster('5a8000c372cd079292a92d35d4ddba3c0f348d3b', 'fleet_slots', 'gold', 'rare', 6, self::DURATION_7D, 'duration_7d', 15000, '4db5665750dfb83bb958280ffd500c7105574068'),
            $this->makeSlotBooster('f8fd610825fb4a442e27e4e9add74f050e040e27', 'fleet_slots', 'silver', 'uncommon', 4, self::DURATION_7D, 'duration_7d', 10000, 'd38f4e83f906ad747ec2601da836c0b11703e3b3'),
            $this->makeSlotBooster('0684c6a5a42acbb3cd134913d421fc28dae6b90d', 'fleet_slots', 'bronze', 'common', 2, self::DURATION_7D, 'duration_7d', 5000, '446d0d01503f8b845c3d3330c4dab673166570e1'),
            $this->makeSlotBooster('1808bf7639b81ac3ac87bcb7eb3bbba0a1874d0a', 'fleet_slots', 'gold', 'rare', 6, self::DURATION_30D, 'duration_30d', 56250, '2fa215f7fe22370b9fd83796dc6baa17aed3f75a'),
            $this->makeSlotBooster('c4e598a85805a7eb3ca70f9265cbd366fc4d2b0e', 'fleet_slots', 'silver', 'uncommon', 4, self::DURATION_30D, 'duration_30d', 37500, '8a133b938e57285a3de891dd4b82b594d4e808a3'),
            $this->makeSlotBooster('94a28491b6fd85003f1cb151e88dde106f1d7596', 'fleet_slots', 'bronze', 'common', 2, self::DURATION_30D, 'duration_30d', 18750, '8ab6d921069f01d8cb843f4bc37f51e5cf0c4318'),
            $this->makeSlotBooster('1f7024c4f6493f0c589e1b00c76e6ced258c00e5', 'fleet_slots', 'gold', 'rare', 6, self::DURATION_90D, 'duration_90d', 157500, 'fa17391a273844ee8e71d4625ce7381b458cf1ad'),
            $this->makeSlotBooster('a693c5ce3f5676efaaf0781d94234bea4f599d2e', 'fleet_slots', 'silver', 'uncommon', 4, self::DURATION_90D, 'duration_90d', 105000, 'f7fc4e566869a8661ac5ef4a75ef9bd5fa5024e1'),
            $this->makeSlotBooster('bb47add58876240199a18ddacc2db07789be1934', 'fleet_slots', 'bronze', 'common', 2, self::DURATION_90D, 'duration_90d', 52500, 'a61bbfc57d4b70abff2365005bbcaf918796d784'),

            // ── M.O.O.N.S. (3 items, disabled coming soon) ──────────────────────────
            $this->makeDisabledItem('45d6660308689c65d97f3c27327b0b31f880ae75', 'moons', 'moons', 'gold', 'rare', 1800, 'duration_30m', 100000, 'dm', '6a9a75066da0a9fb929def1f2c6cd3a9bcf84afa', [self::CATEGORY_CONSTRUCTION, self::CATEGORY_ALL]),
            $this->makeDisabledItem('fd895a5c9fd978b9c5c7b65158099773ba0eccef', 'moons', 'moons', 'silver', 'uncommon', 3600, 'duration_60m', 50000, 'dm', '68522d45e2962071dd7ad69d36e5835e6c537170', [self::CATEGORY_CONSTRUCTION, self::CATEGORY_ALL]),
            $this->makeDisabledItem('485a6d5624d9de836d3eb52b181b13423f795770', 'moons', 'moons', 'bronze', 'common', 5400, 'duration_90m', 30000, 'dm', '65f9589a497c3613d22e000e807329c34ad42077', [self::CATEGORY_CONSTRUCTION, self::CATEGORY_ALL]),

            // ── Character Class items (3 items) ─────────────────────────────────────
            $this->makeCharacterClass('77eff880829027daf23b755e14820a60c4c6fd93', 'class_general', CharacterClass::GENERAL->value, 500000, '4b999ea0089c6358b5531635b37e280cfae62da2'),
            $this->makeCharacterClass('2dd05cc4c0e185fce2e712112dc44932027aee98', 'class_discoverer', CharacterClass::DISCOVERER->value, 500000, 'fd416ac8494ed3de3ca701af477d93c30227256b'),
            $this->makeCharacterClass('9374c79a24b84c4331f0d26526ef6c2d33319a6e', 'class_collector', CharacterClass::COLLECTOR->value, 500000, '09726bf92556fc12b55ec5ee00516af0223b7713'),

            // ── Alliance Class items (3 items, disabled coming soon) ────────────────
            $this->makeDisabledItem('1aa36213cb676fd5baad5edc2bee4fbe117a778b', 'alliance_class', 'alliance_class_researchers', null, 'common', null, 'duration_permanent', 500000, 'dm', '55f7003a5cf07e52b38f11b81129ac5042dff4da', [self::CATEGORY_ALL], false, true),
            $this->makeDisabledItem('6c9fe5e35bdad0d4e3382eb6a5aeac6bc8263752', 'alliance_class', 'alliance_class_traders', null, 'common', null, 'duration_permanent', 500000, 'dm', '5df93e894bb92e987219fc9d669c9a276ceb5499', [self::CATEGORY_ALL], false, true),
            $this->makeDisabledItem('9b48e257cbef6c5df0f03a47cead7f9abda3d437', 'alliance_class', 'alliance_class_warriors', null, 'common', null, 'duration_permanent', 500000, 'dm', '48ca2adbb95b37db83777b659cfc4042c179fece', [self::CATEGORY_ALL], false, true),

            // ── Buddy Items (3 disabled placeholders reusing existing tier icons) ───
            $this->makeDisabledItem('b000000000000000000000000000000000000001', 'buddy_placeholder', 'buddy_item_metal', 'gold', 'buddy', self::DURATION_7D, 'duration_7d', 0, 'buddypoints', '3d0e872a750a6dae2f2a5a7011ec79794bb0e676', [self::CATEGORY_BUDDY_ITEMS, self::CATEGORY_ALL]),
            $this->makeDisabledItem('b000000000000000000000000000000000000002', 'buddy_placeholder', 'buddy_item_crystal', 'silver', 'buddy', self::DURATION_7D, 'duration_7d', 0, 'buddypoints', 'bdb4508609de1df58bf4a6108fff73078c89f777', [self::CATEGORY_BUDDY_ITEMS, self::CATEGORY_ALL]),
            $this->makeDisabledItem('b000000000000000000000000000000000000003', 'buddy_placeholder', 'buddy_item_deuterium', 'bronze', 'buddy', self::DURATION_7D, 'duration_7d', 0, 'buddypoints', 'd52a66ed7b32cf220746cc3618a885876fce520e', [self::CATEGORY_BUDDY_ITEMS, self::CATEGORY_ALL]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function makeSpeedup(string $ref, string $type, string $tier, string $rarity, int $reductionSeconds, string $durationLabel, int $price, string $imageHash): array
    {
        return [
            'ref' => $ref,
            'type' => $type,
            'name_key' => $type,
            'desc_key' => $type,
            'tier_key' => $tier,
            'rarity' => $rarity,
            'group_key' => null,
            'bonus_value' => $reductionSeconds,
            'duration' => 0,
            'duration_param' => $durationLabel,
            'duration_label_key' => 'now',
            'price' => $price,
            'currency' => 'dm',
            'image_hash' => $imageHash,
            'image_dir' => 'icons',
            'categories' => [self::CATEGORY_SPECIAL_OFFERS, self::CATEGORY_CONSTRUCTION, self::CATEGORY_ALL],
            'moon_only' => false,
            'planet_only' => false,
            'account_wide' => $type === 'newtron',
            'extendable' => false,
            'buyable' => true,
            'coming_soon' => false,
            'is_character_class' => false,
            'is_alliance_class' => false,
            'rules_key' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function makeResourcePack(string $ref, string $key, string $resource, int $price, string $imageHash): array
    {
        return [
            'ref' => $ref,
            'type' => 'resource_pack',
            'resource' => $resource,
            'name_key' => $key,
            'desc_key' => $key,
            'tier_key' => null,
            'rarity' => 'common',
            'group_key' => null,
            'bonus_value' => 24,
            'duration' => 0,
            'duration_param' => null,
            'duration_label_key' => 'now',
            'price' => $price,
            'currency' => 'dm',
            'image_hash' => $imageHash,
            'image_dir' => 'icons/items',
            'categories' => [self::CATEGORY_RESOURCES, self::CATEGORY_ALL],
            'moon_only' => false,
            'planet_only' => false,
            'account_wide' => false,
            'extendable' => false,
            'buyable' => true,
            'coming_soon' => false,
            'is_character_class' => false,
            'is_alliance_class' => false,
            'rules_key' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function makeBooster(string $ref, string $groupKey, string $tier, string $rarity, int $percent, int $duration, string $durationLabelKey, int $price, string $imageHash): array
    {
        return [
            'ref' => $ref,
            'type' => $groupKey,
            'name_key' => $groupKey,
            'desc_key' => $groupKey,
            'tier_key' => $tier,
            'rarity' => $rarity,
            'group_key' => $groupKey,
            'bonus_value' => $percent,
            'duration' => $duration,
            'duration_param' => $percent . '%',
            'duration_label_key' => $durationLabelKey,
            'price' => $price,
            'currency' => 'dm',
            'image_hash' => $imageHash,
            'image_dir' => 'icons/items',
            'categories' => [self::CATEGORY_RESOURCES, self::CATEGORY_ALL],
            'moon_only' => false,
            'planet_only' => true,
            'account_wide' => false,
            'extendable' => true,
            'buyable' => true,
            'coming_soon' => false,
            'is_character_class' => false,
            'is_alliance_class' => false,
            'rules_key' => 'rules_tooltip_booster',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function makeFields(string $ref, string $groupKey, string $tier, string $rarity, int $fields, int $price, string $imageHash, bool $moonOnly): array
    {
        return [
            'ref' => $ref,
            'type' => $groupKey,
            'name_key' => $groupKey,
            'desc_key' => $groupKey,
            'tier_key' => $tier,
            'rarity' => $rarity,
            'group_key' => $groupKey,
            'bonus_value' => $fields,
            'duration' => null,
            'duration_param' => (string) $fields,
            'duration_label_key' => $moonOnly ? 'duration_permanent_moon' : 'duration_permanent',
            'price' => $price,
            'currency' => 'dm',
            'image_hash' => $imageHash,
            'image_dir' => 'icons/items',
            'categories' => [self::CATEGORY_CONSTRUCTION, self::CATEGORY_ALL],
            'moon_only' => $moonOnly,
            'planet_only' => !$moonOnly,
            'account_wide' => false,
            'extendable' => false,
            'buyable' => true,
            'coming_soon' => false,
            'is_character_class' => false,
            'is_alliance_class' => false,
            'rules_key' => 'rules_tooltip_fields',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function makeSlotBooster(string $ref, string $groupKey, string $tier, string $rarity, int $slots, int $duration, string $durationLabelKey, int $price, string $imageHash): array
    {
        return [
            'ref' => $ref,
            'type' => $groupKey,
            'name_key' => $groupKey,
            'desc_key' => $groupKey,
            'tier_key' => $tier,
            'rarity' => $rarity,
            'group_key' => $groupKey,
            'bonus_value' => $slots,
            'duration' => $duration,
            'duration_param' => (string) $slots,
            'duration_label_key' => $durationLabelKey,
            'price' => $price,
            'currency' => 'dm',
            'image_hash' => $imageHash,
            'image_dir' => 'icons/items',
            'categories' => [self::CATEGORY_CONSTRUCTION, self::CATEGORY_ALL],
            'moon_only' => false,
            'planet_only' => false,
            'account_wide' => true,
            'extendable' => true,
            'buyable' => true,
            'coming_soon' => false,
            'is_character_class' => false,
            'is_alliance_class' => false,
            'rules_key' => 'rules_tooltip_slots',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function makeCharacterClass(string $ref, string $nameKey, int $classId, int $price, string $imageHash): array
    {
        return [
            'ref' => $ref,
            'type' => 'character_class',
            'name_key' => $nameKey,
            'desc_key' => $nameKey,
            'tier_key' => null,
            'rarity' => 'common',
            'group_key' => null,
            'bonus_value' => $classId,
            'duration' => null,
            'duration_param' => null,
            'duration_label_key' => 'duration_permanent',
            'price' => $price,
            'currency' => 'dm',
            'image_hash' => $imageHash,
            'image_dir' => 'icons/items',
            'categories' => [self::CATEGORY_ALL],
            'moon_only' => false,
            'planet_only' => false,
            'account_wide' => true,
            'extendable' => false,
            'buyable' => true,
            'coming_soon' => false,
            'is_character_class' => true,
            'is_alliance_class' => false,
            'rules_key' => null,
        ];
    }

    /**
     * @param array<int, string> $categories
     * @return array<string, mixed>
     */
    private function makeDisabledItem(
        string $ref,
        string $type,
        string $nameKey,
        string|null $tier,
        string $rarity,
        int|null $duration,
        string $durationLabelKey,
        int $price,
        string $currency,
        string $imageHash,
        array $categories,
        bool $isCharacterClass = false,
        bool $isAllianceClass = false,
    ): array {
        return [
            'ref' => $ref,
            'type' => $type,
            'name_key' => $nameKey,
            'desc_key' => $nameKey,
            'tier_key' => $tier,
            'rarity' => $rarity,
            'group_key' => null,
            'bonus_value' => 0,
            'duration' => $duration,
            'duration_param' => null,
            'duration_label_key' => $durationLabelKey,
            'price' => $price,
            'currency' => $currency,
            'image_hash' => $imageHash,
            'image_dir' => 'icons/items',
            'categories' => $categories,
            'moon_only' => false,
            'planet_only' => false,
            'account_wide' => false,
            'extendable' => false,
            'buyable' => false,
            'coming_soon' => true,
            'is_character_class' => $isCharacterClass,
            'is_alliance_class' => $isAllianceClass,
            'rules_key' => null,
        ];
    }
}
