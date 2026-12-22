<?php

return [
    'limit' => [
        'active_commissions' => 'Your plan allows up to :limit active commissions. Complete, deliver or cancel one, or check the Pro plan.',
        'clients' => 'Your plan allows up to :limit clients. Check the Pro plan to add more.',
        'storage_mb' => 'Your plan storage (:limit MB) is full. Delete files or check the Pro plan.',
        'portfolio_items' => 'Your plan allows up to :limit portfolio works. Check the Pro plan to publish more.',
        'members' => 'Your plan allows up to :limit members.',
        'workspaces' => 'On the Free plan you can own :limit studio. Subscribe to Pro or Studio on the studio you already have to create another.',
        'owned_workspaces' => 'You reached the maximum of :limit owned studios.',
    ],
    'feature' => [
        'client_portal' => 'Client tracking links are part of the Pro plan.',
        'finance_annual' => 'The annual report is part of the Pro plan.',
        'portfolio_custom' => 'The portfolio banner is part of the Pro plan.',
        'team' => 'Inviting team members is part of the Studio plan.',
    ],
    'highlight' => [
        'client_portal' => 'Client tracking links',
        'finance_annual' => 'Annual financial report',
        'portfolio_custom' => 'Portfolio with banner and no Artzen branding',
        'team' => 'Invitations and per-member permissions',
    ],
    'trial_unavailable' => 'The free trial was already used in this studio or is not available.',
    'manage_in_stripe' => 'Card subscriptions are managed in "Manage subscription".',
    'stripe_unavailable' => 'Online payment is unavailable right now.',
    'already_subscribed' => 'This studio already has a paid subscription. Use "Manage subscription".',
    'nothing_to_cancel' => 'There is no active subscription to cancel.',
    'team' => [
        'already_member' => 'This person is already on the team.',
        'already_invited' => 'There is already an open invitation for this e-mail.',
        'invalid' => 'This invitation is no longer valid. Ask for a new one.',
        'other_email' => 'This invitation was sent to :email. Sign in with that account to accept it.',
        'owner_only' => 'Only the studio owner can invite, change or remove admins.',
        'not_self' => 'You cannot change your own access.',
        'owner_fixed' => 'The studio owner cannot be changed or removed.',
        'owner_cannot_leave' => 'The owner cannot leave their own studio.',
        'transfer_owner_only' => 'Only the owner can hand the studio over to someone else.',
    ],
];
