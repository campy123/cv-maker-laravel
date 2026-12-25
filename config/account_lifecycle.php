<?php

return [
    // A legal review and an explicit code/configuration change are required
    // before any account expiration policy can be used.
    'deletion_policy_enabled' => false,
    'retention_days' => null,

    // Commercial proposal only. This value does not activate a policy.
    'proposed_retention_days' => 30,
];
