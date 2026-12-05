<?php

namespace App\Tests\Unit;

use App\Validator\PasswordStrength;
use App\Validator\PasswordStrengthValidator;
use Symfony\Component\Validator\ConstraintValidatorInterface;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

/** @extends ConstraintValidatorTestCase<PasswordStrengthValidator> */
class PasswordStrengthValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): ConstraintValidatorInterface
    {
        return new PasswordStrengthValidator();
    }

    public function testStrongPasswordIsValid(): void
    {
        $this->validate('Correct-Horse-Battery-42', new PasswordStrength());

        $this->assertNoViolation();
    }

    public function testWeakPasswordIsRejected(): void
    {
        $constraint = new PasswordStrength();
        $this->validate('azerty', $constraint);

        $this->buildViolation($constraint->message)->setParameter('{{ score }}', '0')->assertRaised();
    }

    public function testNonStringIsIgnored(): void
    {
        $this->validate(null, new PasswordStrength());

        $this->assertNoViolation();
    }
}
