<?php

namespace OGame\GameConstants;

/**
 * Defines OGame Directives (IPI) chapters, tasks, requirements, and rewards.
 *
 * Chapters mirror Ursa OGame Directives I–V and VII (renumbered to VI),
 * omitting Lifeforms (Ursa VI) and Orion/Lithium (Ursa VIII).
 * Dark Matter reward amounts are stored as Ursa base values and scaled
 * at runtime via SettingsService::scaleDarkMatterPrice().
 */
class DirectiveCatalog
{
    public const TRACKED_PRODUCED_UNITS = [
        'small_cargo',
        'solar_satellite',
        'espionage_probe',
        'colony_ship',
        'rocket_launcher',
        'light_laser',
        'heavy_laser',
        'heavy_fighter',
        'recycler',
    ];

    public const DEFAULT_TASK_IMAGE = '/img/icons/1c31f5aabe222ec0ec58ebbcdc9586.jpg';
    public const NOVA_IMAGE = '/img/icons/7e81fd6abb319907e7db2753aab275.png';

    /**
     * Return all directive chapters with their tasks, requirements, and base rewards.
     *
     * @return array<int, array{
     *     id: int,
     *     roman: string,
     *     rewards: array{metal?: int, crystal?: int, deuterium?: int, dark_matter_base?: int, units?: array<string, int>},
     *     tasks: array<int, array{
     *         id: int,
     *         image: string,
     *         actions: array<int, array{key: string, type: string, target?: string, value?: int}>,
     *         rewards: array{metal?: int, crystal?: int, deuterium?: int, dark_matter_base?: int, units?: array<string, int>}
     *     }>
     * }>
     */
    public static function getChapters(): array
    {
        return [
            4001 => [
                'id' => 4001,
                'roman' => 'I',
                'rewards' => [
                    'metal' => 5000,
                    'crystal' => 2500,
                    'deuterium' => 500,
                    'dark_matter_base' => 1000,
                ],
                'tasks' => [
                    5001 => [
                        'id' => 5001,
                        'image' => self::NOVA_IMAGE,
                        'actions' => [
                            ['key' => 'open_overview', 'type' => 'event', 'target' => 'directives_opened'],
                        ],
                        'rewards' => ['dark_matter_base' => 500],
                    ],
                    5002 => [
                        'id' => 5002,
                        'image' => '/img/objects/hq/metalMine.webp',
                        'actions' => [
                            ['key' => 'metal_mine_1', 'type' => 'building', 'target' => 'metal_mine', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 50],
                    ],
                    5003 => [
                        'id' => 5003,
                        'image' => '/img/objects/hq/solarPlant.webp',
                        'actions' => [
                            ['key' => 'solar_plant_1', 'type' => 'building', 'target' => 'solar_plant', 'value' => 1],
                            ['key' => 'positive_energy', 'type' => 'positive_energy'],
                        ],
                        'rewards' => ['metal' => 50],
                    ],
                    5004 => [
                        'id' => 5004,
                        'image' => '/img/objects/hq/metalMine.webp',
                        'actions' => [
                            ['key' => 'metal_mine_2', 'type' => 'building', 'target' => 'metal_mine', 'value' => 2],
                        ],
                        'rewards' => ['metal' => 50],
                    ],
                    5005 => [
                        'id' => 5005,
                        'image' => '/img/objects/hq/metalMine.webp',
                        'actions' => [
                            ['key' => 'metal_mine_90', 'type' => 'metal_mine_percent_90'],
                        ],
                        'rewards' => ['metal' => 50],
                    ],
                    5006 => [
                        'id' => 5006,
                        'image' => '/img/objects/hq/solarPlant.webp',
                        'actions' => [
                            ['key' => 'solar_plant_2', 'type' => 'building', 'target' => 'solar_plant', 'value' => 2],
                        ],
                        'rewards' => ['metal' => 50, 'crystal' => 30],
                    ],
                    5007 => [
                        'id' => 5007,
                        'image' => '/img/objects/hq/metalMine.webp',
                        'actions' => [
                            ['key' => 'metal_mine_100', 'type' => 'metal_mine_percent_100'],
                        ],
                        'rewards' => ['metal' => 50],
                    ],
                    5008 => [
                        'id' => 5008,
                        'image' => '/img/objects/hq/metalMine.webp',
                        'actions' => [
                            ['key' => 'metal_mine_3', 'type' => 'building', 'target' => 'metal_mine', 'value' => 3],
                            ['key' => 'solar_plant_3', 'type' => 'building', 'target' => 'solar_plant', 'value' => 3],
                            ['key' => 'metal_mine_4', 'type' => 'building', 'target' => 'metal_mine', 'value' => 4],
                        ],
                        'rewards' => ['metal' => 150, 'crystal' => 50],
                    ],
                    5009 => [
                        'id' => 5009,
                        'image' => '/img/objects/hq/crystalMine.webp',
                        'actions' => [
                            ['key' => 'crystal_mine_1', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 50, 'crystal' => 30],
                    ],
                    5010 => [
                        'id' => 5010,
                        'image' => '/img/objects/hq/crystalMine.webp',
                        'actions' => [
                            ['key' => 'solar_plant_4', 'type' => 'building', 'target' => 'solar_plant', 'value' => 4],
                            ['key' => 'metal_mine_5', 'type' => 'building', 'target' => 'metal_mine', 'value' => 5],
                            ['key' => 'crystal_mine_2', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 2],
                            ['key' => 'solar_plant_5', 'type' => 'building', 'target' => 'solar_plant', 'value' => 5],
                            ['key' => 'crystal_mine_3', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 3],
                        ],
                        'rewards' => ['metal' => 400, 'crystal' => 200],
                    ],
                    5011 => [
                        'id' => 5011,
                        'image' => '/img/objects/hq/deuteriumSynthesizer.webp',
                        'actions' => [
                            ['key' => 'deuterium_synthesizer_1', 'type' => 'building', 'target' => 'deuterium_synthesizer', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 200, 'crystal' => 100],
                    ],
                    5012 => [
                        'id' => 5012,
                        'image' => '/img/objects/hq/deuteriumSynthesizer.webp',
                        'actions' => [
                            ['key' => 'solar_plant_6', 'type' => 'building', 'target' => 'solar_plant', 'value' => 6],
                            ['key' => 'metal_mine_7', 'type' => 'building', 'target' => 'metal_mine', 'value' => 7],
                            ['key' => 'solar_plant_7', 'type' => 'building', 'target' => 'solar_plant', 'value' => 7],
                            ['key' => 'crystal_mine_5', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 5],
                            ['key' => 'deuterium_synthesizer_2', 'type' => 'building', 'target' => 'deuterium_synthesizer', 'value' => 2],
                            ['key' => 'solar_plant_8', 'type' => 'building', 'target' => 'solar_plant', 'value' => 8],
                            ['key' => 'deuterium_synthesizer_4', 'type' => 'building', 'target' => 'deuterium_synthesizer', 'value' => 4],
                            ['key' => 'solar_plant_9', 'type' => 'building', 'target' => 'solar_plant', 'value' => 9],
                            ['key' => 'deuterium_synthesizer_5', 'type' => 'building', 'target' => 'deuterium_synthesizer', 'value' => 5],
                        ],
                        'rewards' => ['metal' => 3000, 'crystal' => 1000],
                    ],
                    5013 => [
                        'id' => 5013,
                        'image' => '/img/objects/hq/metalStorage.webp',
                        'actions' => [
                            ['key' => 'metal_store_1', 'type' => 'building', 'target' => 'metal_store', 'value' => 1],
                            ['key' => 'crystal_store_1', 'type' => 'building', 'target' => 'crystal_store', 'value' => 1],
                            ['key' => 'deuterium_store_1', 'type' => 'building', 'target' => 'deuterium_store', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 3000, 'crystal' => 1500],
                    ],
                ],
            ],
            4002 => [
                'id' => 4002,
                'roman' => 'II',
                'rewards' => [
                    'metal' => 1500,
                    'crystal' => 750,
                    'deuterium' => 250,
                    'dark_matter_base' => 2000,
                ],
                'tasks' => [
                    5014 => [
                        'id' => 5014,
                        'image' => '/img/objects/hq/transporterSmall.webp',
                        'actions' => [
                            ['key' => 'techtree_small_cargo', 'type' => 'event', 'target' => 'techtree_small_cargo'],
                        ],
                        'rewards' => ['deuterium' => 300],
                    ],
                    5015 => [
                        'id' => 5015,
                        'image' => '/img/objects/hq/researchLaboratory.webp',
                        'actions' => [
                            ['key' => 'research_lab_1', 'type' => 'building', 'target' => 'research_lab', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 100, 'crystal' => 200, 'deuterium' => 100],
                    ],
                    5016 => [
                        'id' => 5016,
                        'image' => '/img/objects/hq/energyTechnology.webp',
                        'actions' => [
                            ['key' => 'energy_technology_1', 'type' => 'research', 'target' => 'energy_technology', 'value' => 1],
                        ],
                        'rewards' => ['crystal' => 500, 'deuterium' => 250],
                    ],
                    5017 => [
                        'id' => 5017,
                        'image' => '/img/objects/hq/combustionDriveTechnology.webp',
                        'actions' => [
                            ['key' => 'combustion_drive_2', 'type' => 'research', 'target' => 'combustion_drive', 'value' => 2],
                        ],
                        'rewards' => ['crystal' => 500, 'deuterium' => 250],
                    ],
                    5018 => [
                        'id' => 5018,
                        'image' => '/img/objects/hq/roboticsFactory.webp',
                        'actions' => [
                            ['key' => 'robot_factory_2', 'type' => 'building', 'target' => 'robot_factory', 'value' => 2],
                        ],
                        'rewards' => ['metal' => 500, 'crystal' => 250, 'deuterium' => 400],
                    ],
                    5019 => [
                        'id' => 5019,
                        'image' => '/img/objects/hq/shipyard.webp',
                        'actions' => [
                            ['key' => 'shipyard_2', 'type' => 'building', 'target' => 'shipyard', 'value' => 2],
                        ],
                        'rewards' => ['metal' => 500, 'crystal' => 250, 'deuterium' => 400],
                    ],
                    5020 => [
                        'id' => 5020,
                        'image' => '/img/objects/hq/transporterSmall.webp',
                        'actions' => [
                            ['key' => 'produce_small_cargo_1', 'type' => 'unit', 'target' => 'small_cargo', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 500, 'crystal' => 250, 'deuterium' => 100],
                    ],
                    5021 => [
                        'id' => 5021,
                        'image' => self::DEFAULT_TASK_IMAGE,
                        'actions' => [
                            ['key' => 'join_alliance', 'type' => 'alliance_member'],
                        ],
                        'rewards' => ['metal' => 300, 'crystal' => 150],
                    ],
                    5022 => [
                        'id' => 5022,
                        'image' => self::DEFAULT_TASK_IMAGE,
                        'actions' => [
                            ['key' => 'rename_home_planet', 'type' => 'home_planet_renamed'],
                        ],
                        'rewards' => ['metal' => 300, 'crystal' => 150],
                    ],
                    5023 => [
                        'id' => 5023,
                        'image' => self::DEFAULT_TASK_IMAGE,
                        'actions' => [
                            ['key' => 'buddy_request_sent', 'type' => 'buddy_request_sent'],
                        ],
                        'rewards' => ['metal' => 300, 'crystal' => 150],
                    ],
                ],
            ],
            4003 => [
                'id' => 4003,
                'roman' => 'III',
                'rewards' => [
                    'metal' => 4000,
                    'crystal' => 1500,
                    'deuterium' => 1000,
                    'dark_matter_base' => 3000,
                ],
                'tasks' => [
                    5024 => [
                        'id' => 5024,
                        'image' => '/img/objects/hq/energyTechnology.webp',
                        'actions' => [
                            ['key' => 'energy_technology_3', 'type' => 'research', 'target' => 'energy_technology', 'value' => 3],
                        ],
                        'rewards' => ['metal' => 2500, 'crystal' => 1500],
                    ],
                    5025 => [
                        'id' => 5025,
                        'image' => '/img/objects/hq/fusionPlant.webp',
                        'actions' => [
                            ['key' => 'fusion_plant_1', 'type' => 'fusion_plant_built'],
                        ],
                        'rewards' => ['metal' => 500, 'crystal' => 250, 'deuterium' => 100],
                    ],
                    5026 => [
                        'id' => 5026,
                        'image' => '/img/objects/hq/fusionPlant.webp',
                        'actions' => [
                            ['key' => 'demolish_fusion_plant', 'type' => 'event', 'target' => 'building_demolished_fusion_plant'],
                        ],
                        'rewards' => ['metal' => 300, 'crystal' => 200, 'deuterium' => 100],
                    ],
                    5027 => [
                        'id' => 5027,
                        'image' => '/img/objects/hq/solarSatellite.webp',
                        'actions' => [
                            ['key' => 'metal_mine_8', 'type' => 'building', 'target' => 'metal_mine', 'value' => 8],
                            ['key' => 'solar_plant_10', 'type' => 'building', 'target' => 'solar_plant', 'value' => 10],
                            ['key' => 'metal_mine_9', 'type' => 'building', 'target' => 'metal_mine', 'value' => 9],
                            ['key' => 'crystal_mine_7', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 7],
                            ['key' => 'produce_solar_satellite_2', 'type' => 'unit', 'target' => 'solar_satellite', 'value' => 2],
                            ['key' => 'deuterium_synthesizer_6', 'type' => 'building', 'target' => 'deuterium_synthesizer', 'value' => 6],
                        ],
                        'rewards' => ['metal' => 5000, 'crystal' => 2500],
                    ],
                    5028 => [
                        'id' => 5028,
                        'image' => '/img/objects/hq/espionageTechnology.webp',
                        'actions' => [
                            ['key' => 'research_lab_3', 'type' => 'building', 'target' => 'research_lab', 'value' => 3],
                            ['key' => 'espionage_technology_2', 'type' => 'research', 'target' => 'espionage_technology', 'value' => 2],
                            ['key' => 'shipyard_3', 'type' => 'building', 'target' => 'shipyard', 'value' => 3],
                            ['key' => 'combustion_drive_3', 'type' => 'research', 'target' => 'combustion_drive', 'value' => 3],
                        ],
                        'rewards' => ['metal' => 3500, 'crystal' => 4500, 'deuterium' => 2500],
                    ],
                    5029 => [
                        'id' => 5029,
                        'image' => '/img/objects/hq/espionageProbe.webp',
                        'actions' => [
                            ['key' => 'produce_espionage_probe_1', 'type' => 'unit', 'target' => 'espionage_probe', 'value' => 1],
                        ],
                        'rewards' => ['crystal' => 1000],
                    ],
                    5030 => [
                        'id' => 5030,
                        'image' => '/img/objects/hq/espionageProbe.webp',
                        'actions' => [
                            ['key' => 'espionage_sent', 'type' => 'event', 'target' => 'espionage_sent'],
                        ],
                        'rewards' => ['crystal' => 500],
                    ],
                    5031 => [
                        'id' => 5031,
                        'image' => '/img/objects/hq/transporterSmall.webp',
                        'actions' => [
                            ['key' => 'fleet_sent_with_resources', 'type' => 'event', 'target' => 'fleet_sent_with_resources'],
                        ],
                        'rewards' => ['metal' => 1500, 'crystal' => 500, 'deuterium' => 250],
                    ],
                    5032 => [
                        'id' => 5032,
                        'image' => '/img/objects/hq/transporterSmall.webp',
                        'actions' => [
                            ['key' => 'fleet_recalled', 'type' => 'event', 'target' => 'fleet_recalled'],
                        ],
                        'rewards' => ['metal' => 500, 'crystal' => 500, 'deuterium' => 500],
                    ],
                ],
            ],
            4004 => [
                'id' => 4004,
                'roman' => 'IV',
                'rewards' => [
                    'metal' => 10000,
                    'crystal' => 5000,
                    'deuterium' => 2500,
                    'dark_matter_base' => 4000,
                ],
                'tasks' => [
                    5033 => [
                        'id' => 5033,
                        'image' => '/img/objects/hq/metalMine.webp',
                        'actions' => [
                            ['key' => 'metal_mine_10', 'type' => 'building', 'target' => 'metal_mine', 'value' => 10],
                            ['key' => 'crystal_mine_8', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 8],
                            ['key' => 'metal_mine_11', 'type' => 'building', 'target' => 'metal_mine', 'value' => 11],
                            ['key' => 'crystal_mine_9', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 9],
                            ['key' => 'metal_mine_12', 'type' => 'building', 'target' => 'metal_mine', 'value' => 12],
                            ['key' => 'crystal_mine_10', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 10],
                            ['key' => 'deuterium_synthesizer_7', 'type' => 'building', 'target' => 'deuterium_synthesizer', 'value' => 7],
                            ['key' => 'metal_mine_13', 'type' => 'building', 'target' => 'metal_mine', 'value' => 13],
                            ['key' => 'crystal_mine_11', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 11],
                            ['key' => 'deuterium_synthesizer_8', 'type' => 'building', 'target' => 'deuterium_synthesizer', 'value' => 8],
                            ['key' => 'metal_mine_14', 'type' => 'building', 'target' => 'metal_mine', 'value' => 14],
                            ['key' => 'crystal_mine_12', 'type' => 'building', 'target' => 'crystal_mine', 'value' => 12],
                            ['key' => 'deuterium_synthesizer_10', 'type' => 'building', 'target' => 'deuterium_synthesizer', 'value' => 10],
                        ],
                        'rewards' => ['metal' => 50000, 'crystal' => 15000, 'deuterium' => 5000],
                    ],
                    5034 => [
                        'id' => 5034,
                        'image' => '/img/objects/hq/impulseDriveTechnology.webp',
                        'actions' => [
                            ['key' => 'espionage_technology_4', 'type' => 'research', 'target' => 'espionage_technology', 'value' => 4],
                            ['key' => 'impulse_drive_3', 'type' => 'research', 'target' => 'impulse_drive', 'value' => 3],
                        ],
                        'rewards' => ['metal' => 12000, 'crystal' => 30000, 'deuterium' => 4000],
                    ],
                    5035 => [
                        'id' => 5035,
                        'image' => '/img/objects/hq/astrophysicsTechnology.webp',
                        'actions' => [
                            ['key' => 'astrophysics_1', 'type' => 'research', 'target' => 'astrophysics', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 2000, 'crystal' => 4000, 'deuterium' => 2000],
                    ],
                    5036 => [
                        'id' => 5036,
                        'image' => '/img/objects/hq/shipyard.webp',
                        'actions' => [
                            ['key' => 'shipyard_4', 'type' => 'building', 'target' => 'shipyard', 'value' => 4],
                        ],
                        'rewards' => ['metal' => 1000, 'crystal' => 500, 'deuterium' => 250],
                    ],
                    5037 => [
                        'id' => 5037,
                        'image' => '/img/objects/hq/colonyShip.webp',
                        'actions' => [
                            ['key' => 'produce_colony_ship_1', 'type' => 'unit', 'target' => 'colony_ship', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 5000, 'crystal' => 8000, 'deuterium' => 2500],
                    ],
                    5038 => [
                        'id' => 5038,
                        'image' => '/img/objects/hq/colonyShip.webp',
                        'actions' => [
                            ['key' => 'colonize_planet', 'type' => 'colony_established'],
                        ],
                        'rewards' => ['units' => ['colony_ship' => 1]],
                    ],
                    5039 => [
                        'id' => 5039,
                        'image' => self::DEFAULT_TASK_IMAGE,
                        'actions' => [
                            ['key' => 'rename_colony_planet', 'type' => 'colony_planet_renamed'],
                        ],
                        'rewards' => ['metal' => 5000, 'crystal' => 1500, 'deuterium' => 500],
                    ],
                    5040 => [
                        'id' => 5040,
                        'image' => '/img/objects/hq/solarPlant.webp',
                        'actions' => [
                            ['key' => 'colony_metal_mine_2', 'type' => 'colony_building', 'target' => 'metal_mine', 'value' => 2],
                            ['key' => 'colony_solar_plant_1', 'type' => 'colony_building', 'target' => 'solar_plant', 'value' => 1],
                            ['key' => 'colony_metal_mine_3', 'type' => 'colony_building', 'target' => 'metal_mine', 'value' => 3],
                            ['key' => 'colony_solar_plant_2', 'type' => 'colony_building', 'target' => 'solar_plant', 'value' => 2],
                            ['key' => 'colony_metal_mine_5', 'type' => 'colony_building', 'target' => 'metal_mine', 'value' => 5],
                            ['key' => 'colony_solar_plant_3', 'type' => 'colony_building', 'target' => 'solar_plant', 'value' => 3],
                            ['key' => 'colony_crystal_mine_2', 'type' => 'colony_building', 'target' => 'crystal_mine', 'value' => 2],
                            ['key' => 'colony_solar_plant_4', 'type' => 'colony_building', 'target' => 'solar_plant', 'value' => 4],
                            ['key' => 'colony_crystal_mine_3', 'type' => 'colony_building', 'target' => 'crystal_mine', 'value' => 3],
                            ['key' => 'colony_solar_plant_5', 'type' => 'colony_building', 'target' => 'solar_plant', 'value' => 5],
                        ],
                        'rewards' => ['metal' => 1000, 'crystal' => 500],
                    ],
                    5041 => [
                        'id' => 5041,
                        'image' => '/img/objects/hq/computerTechnology.webp',
                        'actions' => [
                            ['key' => 'computer_technology_1', 'type' => 'research', 'target' => 'computer_technology', 'value' => 1],
                        ],
                        'rewards' => ['crystal' => 200, 'deuterium' => 300],
                    ],
                    5042 => [
                        'id' => 5042,
                        'image' => '/img/objects/hq/transporterSmall.webp',
                        'actions' => [
                            ['key' => 'expedition_small_cargo', 'type' => 'event', 'target' => 'expedition_completed_small_cargo'],
                        ],
                        'rewards' => ['metal' => 2000, 'crystal' => 2000],
                    ],
                ],
            ],
            4005 => [
                'id' => 4005,
                'roman' => 'V',
                'rewards' => [
                    'metal' => 15000,
                    'crystal' => 7500,
                    'deuterium' => 1500,
                    'dark_matter_base' => 5000,
                ],
                'tasks' => [
                    5043 => [
                        'id' => 5043,
                        'image' => '/img/objects/hq/rocketLauncher.webp',
                        'actions' => [
                            ['key' => 'produce_rocket_launcher_1', 'type' => 'unit', 'target' => 'rocket_launcher', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 1000],
                    ],
                    5044 => [
                        'id' => 5044,
                        'image' => '/img/objects/hq/laserTechnology.webp',
                        'actions' => [
                            ['key' => 'laser_technology_3', 'type' => 'research', 'target' => 'laser_technology', 'value' => 3],
                        ],
                        'rewards' => ['metal' => 700, 'crystal' => 350],
                    ],
                    5045 => [
                        'id' => 5045,
                        'image' => '/img/objects/hq/laserCannonLight.webp',
                        'actions' => [
                            ['key' => 'produce_light_laser_1', 'type' => 'unit', 'target' => 'light_laser', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 750, 'crystal' => 250],
                    ],
                    5046 => [
                        'id' => 5046,
                        'image' => '/img/objects/hq/laserTechnology.webp',
                        'actions' => [
                            ['key' => 'laser_technology_6', 'type' => 'research', 'target' => 'laser_technology', 'value' => 6],
                        ],
                        'rewards' => ['metal' => 5600, 'crystal' => 2800],
                    ],
                    5047 => [
                        'id' => 5047,
                        'image' => '/img/objects/hq/laserCannonHeavy.webp',
                        'actions' => [
                            ['key' => 'produce_heavy_laser_1', 'type' => 'unit', 'target' => 'heavy_laser', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 3000, 'crystal' => 1000],
                    ],
                    5048 => [
                        'id' => 5048,
                        'image' => '/img/objects/hq/armorTechnology.webp',
                        'actions' => [
                            ['key' => 'armor_technology_2', 'type' => 'research', 'target' => 'armor_technology', 'value' => 2],
                        ],
                        'rewards' => ['metal' => 1500],
                    ],
                    5049 => [
                        'id' => 5049,
                        'image' => '/img/objects/hq/researchLaboratory.webp',
                        'actions' => [
                            ['key' => 'research_lab_4', 'type' => 'building', 'target' => 'research_lab', 'value' => 4],
                        ],
                        'rewards' => ['metal' => 800, 'crystal' => 1600, 'deuterium' => 800],
                    ],
                    5050 => [
                        'id' => 5050,
                        'image' => '/img/objects/hq/weaponsTechnology.webp',
                        'actions' => [
                            ['key' => 'weapon_technology_1', 'type' => 'research', 'target' => 'weapon_technology', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 400, 'crystal' => 100],
                    ],
                    5051 => [
                        'id' => 5051,
                        'image' => '/img/objects/hq/researchLaboratory.webp',
                        'actions' => [
                            ['key' => 'research_lab_6', 'type' => 'building', 'target' => 'research_lab', 'value' => 6],
                        ],
                        'rewards' => ['metal' => 4800, 'crystal' => 9600, 'deuterium' => 4800],
                    ],
                    5052 => [
                        'id' => 5052,
                        'image' => '/img/objects/hq/shieldingTechnology.webp',
                        'actions' => [
                            ['key' => 'shielding_technology_1', 'type' => 'research', 'target' => 'shielding_technology', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 100, 'crystal' => 300],
                    ],
                    5053 => [
                        'id' => 5053,
                        'image' => '/img/objects/hq/fighterHeavy.webp',
                        'actions' => [
                            ['key' => 'produce_heavy_fighter_1', 'type' => 'unit', 'target' => 'heavy_fighter', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 3000, 'crystal' => 2000],
                    ],
                ],
            ],
            4006 => [
                'id' => 4006,
                'roman' => 'VI',
                'rewards' => [
                    'metal' => 5000,
                    'crystal' => 2500,
                    'deuterium' => 1500,
                    'dark_matter_base' => 3000,
                ],
                'tasks' => [
                    5067 => [
                        'id' => 5067,
                        'image' => '/img/objects/hq/recycler.webp',
                        'actions' => [
                            ['key' => 'produce_recycler_1', 'type' => 'unit', 'target' => 'recycler', 'value' => 1],
                        ],
                        'rewards' => ['metal' => 5000, 'crystal' => 2500, 'deuterium' => 1000],
                    ],
                    5068 => [
                        'id' => 5068,
                        'image' => '/img/objects/hq/recycler.webp',
                        'actions' => [
                            ['key' => 'debris_recycled', 'type' => 'event', 'target' => 'debris_recycled'],
                        ],
                        'rewards' => ['metal' => 10000, 'crystal' => 5000],
                    ],
                    5069 => [
                        'id' => 5069,
                        'image' => self::DEFAULT_TASK_IMAGE,
                        'actions' => [
                            ['key' => 'character_class_selected', 'type' => 'character_class_selected'],
                        ],
                        'rewards' => ['metal' => 2500, 'crystal' => 1000, 'deuterium' => 500],
                    ],
                    5070 => [
                        'id' => 5070,
                        'image' => self::DEFAULT_TASK_IMAGE,
                        'actions' => [
                            ['key' => 'merchant_called', 'type' => 'merchant_called'],
                        ],
                        'rewards' => ['dark_matter_base' => 2500],
                    ],
                ],
            ],
        ];
    }

    /**
     * Find a chapter definition by ID.
     *
     * @return array<string, mixed>|null
     */
    public static function getChapter(int $chapterId): array|null
    {
        return self::getChapters()[$chapterId] ?? null;
    }

    /**
     * Find a task definition and its parent chapter ID by task ID.
     *
     * @return array{chapterId: int, task: array<string, mixed>}|null
     */
    public static function findTask(int $taskId): array|null
    {
        foreach (self::getChapters() as $chapterId => $chapter) {
            if (isset($chapter['tasks'][$taskId])) {
                return [
                    'chapterId' => $chapterId,
                    'task' => $chapter['tasks'][$taskId],
                ];
            }
        }

        return null;
    }
}
