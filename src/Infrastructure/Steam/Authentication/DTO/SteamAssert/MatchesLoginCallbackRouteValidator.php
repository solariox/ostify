<?php

namespace App\Infrastructure\Steam\Authentication\DTO\SteamAssert;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Without this check, a Steam response issued for another website could be replayed here to log in as its user.
 */
class MatchesLoginCallbackRouteValidator extends ConstraintValidator
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof MatchesLoginCallbackRoute) {
            throw new UnexpectedTypeException($constraint, MatchesLoginCallbackRoute::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        $expected = $this->urlGenerator->generate('app_http_steam_callback', [], UrlGeneratorInterface::ABSOLUTE_URL);
        if ($expected !== $value) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ url }}', (string) $value)
                ->setParameter('{{ expected }}', $expected)
                ->addViolation();
        }
    }
}
