<?php
use PHPUnit\Framework\TestCase;
use PAD\Utils\VIN;

final class VinTest extends TestCase
{
    public function test_valid_vin(): void
    {
        $this->assertTrue(VIN::isValidVin('1M8GDM9AXKP042788'));
    }

    public function test_invalid_vin_characters(): void
    {
        $this->assertFalse(VIN::isValidVin('1M8GDM9AOKP042788'));
    }

    public function test_invalid_length(): void
    {
        $this->assertFalse(VIN::isValidVin('123'));
    }
}
