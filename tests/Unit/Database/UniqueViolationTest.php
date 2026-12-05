<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use App\Database\UniqueViolation;
use App\Domain\Exception\DuplicateValueException;
use PDOException;
use PHPUnit\Framework\TestCase;

final class UniqueViolationTest extends TestCase
{
    private const CONSTRAINTS = ['users_email_key' => 'email', 'forklifts_serial_number_key' => 'serial_number'];

    public function testUniqueViolationBecomesFieldError(): void
    {
        try {
            UniqueViolation::rethrow(
                $this->pdoException('23505', 'duplicate key value violates unique constraint "forklifts_serial_number_key"'),
                self::CONSTRAINTS,
            );
        } catch (DuplicateValueException $e) {
            self::assertSame('serial_number', $e->field);

            return;
        }

        self::fail('Oczekiwano DuplicateValueException.');
    }

    public function testOtherConstraintIsRethrownUnchanged(): void
    {
        $original = $this->pdoException('23505', 'duplicate key value violates unique constraint "roles_name_key"');

        $this->expectExceptionObject($original);

        UniqueViolation::rethrow($original, self::CONSTRAINTS);
    }

    public function testOtherDatabaseErrorIsRethrownUnchanged(): void
    {
        $original = $this->pdoException('23503', 'insert or update violates foreign key constraint "users_email_key"');

        $this->expectExceptionObject($original);

        UniqueViolation::rethrow($original, self::CONSTRAINTS);
    }

    private function pdoException(string $sqlState, string $message): PDOException
    {
        // PDO ustawia kod SQLSTATE jako napis, czego konstruktor PDOException nie pozwala zrobić.
        return new class ($message, $sqlState) extends PDOException {
            public function __construct(string $message, string $sqlState)
            {
                parent::__construct($message);
                $this->code = $sqlState;
            }
        };
    }
}
