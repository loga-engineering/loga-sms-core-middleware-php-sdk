# Contributing to Loga SMS PHP SDK

Thank you for considering contributing to the Loga SMS PHP SDK!

## How to Report Issues

Please use the [GitHub Issues](https://github.com/loga-engineering/loga-sms-php-sdk/issues) tab. Include:
- A clear, descriptive title
- Steps to reproduce
- Expected vs actual behaviour
- SDK version, PHP version, and OS

## How to Submit Changes

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (see commit convention below)
4. Push to your fork
5. Open a Pull Request

## Code Style

This project follows [PSR-2](https://www.php-fig.org/psr/psr-2/) and [PSR-12](https://www.php-fig.org/psr/psr-12/) coding standards.

## Testing

```bash
vendor/bin/phpunit
```

## Commit Messages

We use [Conventional Commits](https://www.conventionalcommits.org/):
- `feat: add support for bulk SMS sending`
- `fix: handle null response in status check`
- `docs: update README configuration table`
- `chore: bump Guzzle dependency version`

## Developer Certificate of Origin

By contributing, you agree to the [Developer Certificate of Origin (DCO)](https://developercertificate.org/). All commits must be signed off:

```bash
git commit -s -m "feat: my contribution"
```
