<?php

namespace App\Enums;

/**
 * What staff know best. Each area belongs to one of the two tracks of the department.
 * It needs a name in lang/{ms,en}/ui.php under experts.area, and a picture in expertise-art.tsx.
 */
enum Expertise: string
{
    case Networking = 'networking';
    case InternetOfThings = 'iot';
    case Cybersecurity = 'cybersecurity';
    case Cloud = 'cloud';
    case Servers = 'servers';
    case Wireless = 'wireless';

    case Web = 'web';
    case Mobile = 'mobile';
    case Database = 'database';
    case ArtificialIntelligence = 'ai';
    case Design = 'design';
    case Engineering = 'engineering';

    /**
     * @return list<array{key: string, areas: list<string>}>
     */
    public static function tracks(): array
    {
        return [
            ['key' => 'network', 'areas' => ['networking', 'iot', 'cybersecurity', 'cloud', 'servers', 'wireless']],
            ['key' => 'software', 'areas' => ['web', 'mobile', 'database', 'ai', 'design', 'engineering']],
        ];
    }
}
