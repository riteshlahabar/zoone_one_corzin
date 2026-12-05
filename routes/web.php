<?php

/*
 * Intentionally empty.
 *
 * The site root belongs to the customer storefront, which registers `/` and
 * every other public URL from modules/Customer/Routes/web.php. Routes loaded
 * from this file are registered FIRST and would shadow it, so nothing goes
 * here — a route added here would silently win over a module route of the
 * same URI.
 */
