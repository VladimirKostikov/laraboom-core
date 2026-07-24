<?php

namespace LaraBoom\Attributes;

use Attribute;

/**
 * Wrap the method in a DB transaction.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class Atomic {}
