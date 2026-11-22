<?php

namespace Base\Office\Visio;

use Base\Office\Repository\Visio\SignalRepository;
use Omnimeet\Direct\SignalStoreInterface;

/**
 * omnimeet/direct's handshake kept in the Signal rows (SignalRepository).
 * Registered only when omnimeet/direct is installed: its interface is that
 * package's (config/services.php).
 *
 * @internal
 */
final class SignalStore implements SignalStoreInterface
{
    public function __construct(private readonly SignalRepository $signals)
    {
    }

    public function append(string $room, string $sender, string $type, string $payload): int
    {
        return $this->signals->append($room, $sender, $type, $payload);
    }

    public function read(string $room, int $after = 0, ?string $except = null, int $limit = 200): array
    {
        return $this->signals->read($room, $after, $except, $limit);
    }

    public function purge(string $room): int
    {
        return $this->signals->purge($room);
    }
}
