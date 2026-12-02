# Changelog

## 3.1.1

- The release of 3.1.0: the CI installs omnisense/omnistate (require-dev), whose professional model PHPStan reads.

## 3.1.0

- The members' « Registry » is a page of its own (omnipack/admin 2.2's `#[CrudAction]`):
  `Controller\Admin\Member\Registry`, with the registry and the translator. Route, address, token and permission
  unchanged.
Doctrine is the site's choice: the bundle requires no Doctrine package and runs on omnibridge/eloquent as on
omnibridge/doctrine (omnisense/omnibase 7.2, omnibridge/symfony 3.2). Nothing changes in its code.

- `doctrine/orm`, `doctrine/doctrine-bundle` and `symfony/doctrine-bridge` leave `require` (they stay in `require-dev` for the Doctrine half of
  the suite). A site on Doctrine requires them itself, with `omnibridge/doctrine`; one on Eloquent requires
  `omnibridge/eloquent` and makes its tables with `omnibridge:schema:create` (`omnibridge:schema:update --force` after
  an upgrade). `doctrine/collections` (the entities' collections, no ORM) is required; `omnisense/omnibase` `^7.2`, `omnibridge/symfony` `^3.2`; both bridges suggested.
- Tested without Doctrine: `tests/Kernel/WithoutDoctrineTest` boots the bundle on `Base\Testing\PackageKernel`, Doctrine's namespaces
  absent, makes the schema with `omnibridge:schema:create` and writes and reads a contact request.

## 3.0.0

The bundle presumes no provider: omnimeet/direct, the default video gateway, and omnibridge/doctrine, the
persistence bridge, are suggested.

### Changed

- `omnimeet/direct` and `omnibridge/doctrine` move from `require` to `suggest` (and `require-dev`);
  `omnisense/omnimeet`, the family core, stays required. Without omnimeet/direct the bundle boots:
  `Omnimeet\Direct\Signaling` and the handshake's store are not registered, `VisioGatewayPass` makes an empty
  registry, the omnimeet bundle is not given a "direct" gateway, a room is not opened on the missing default
  gateway, its page says the call is unavailable and the handshake endpoints answer 400;
  `Visio\Gateways::turn()` returns null.
- `Repository\Visio\SignalRepository` no longer implements `Omnimeet\Direct\SignalStoreInterface`: omnimeet/direct
  reads it through `Visio\SignalStore` (internal), registered when that package is installed.
- `Controller\Client\VisioController`'s `Signaling` argument is the last one, nullable.

### Removed

- `Base\Office\Visio\Signaling` and `Base\Office\Visio\TurnCredentials`, deprecated since 1.1 (use
  `Omnimeet\Direct\Signaling` with `Rooms::participantId()`, and `Visio\Gateways::turn()`), and
  `Visio\Gateways::formerTurnCredentials()`.

### Added

- `tests/Kernel/WithoutSuggestedPackagesTest`: the bundle boots with its core only (the gateways hidden).

## 2.0.1

- omnibridge/doctrine `^3.0|^4.0`: the bundle runs on omnibridge/doctrine 4.0 (dates read as `\DateTimeImmutable` in UTC) as on 3.x.

## 2.0.0

omnibase/office is a professional practice on its own site, whatever the profession (a health centre, a notary's or a
lawyer's office), on omnisense/omnibase: the office and its team, online booking with a member's schedule and absences,
documents kept encrypted and shared with a client, and video consultations. It names only `Base\` classes: its
repositories extend `Base\Database\Repository\ServiceEntityRepository` and speak the core's finder language, its
services write through `Base\Contract\UnitOfWork` and read other classes through
`Base\Database\Repository\Repositories`. Each query is written once in the finder language, the appointments given their
client by e-mail (`updateBy()`) and the old signals, access logs and contact requests purged (`deleteBy()`) included,
and compiled by the engine of the persistence chosen (omnibridge/doctrine or omnibridge/eloquent).
