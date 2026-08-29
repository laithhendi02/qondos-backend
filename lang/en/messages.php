<?php

return [
    // Authentication
    'register_success'             => 'Registration successful',
    'login_success'                => 'Login successful',
    'logout_success'               => 'Logout successful',
    'invalid_credentials'          => 'Invalid phone number or password',
    'account_under_review'         => 'Your account is under review by the administration',
    'incomplete_profile'           => 'Technician profile incomplete',

    // Location
    'location_updated'             => 'Location updated successfully',
    'location_required'            => 'Please update your location first',

    // Orders (General)
    'order_created'                => 'Order created successfully',
    'order_not_available'          => 'This order is no longer available',
    'order_accepted'               => 'Order accepted, waiting for customer approval',
    'order_already_taken'          => 'Order already taken by another technician',
    'order_not_pending_customer'   => 'Order is not awaiting your approval',
    'order_not_in_progress'        => 'Order is not in progress',
    'order_sent_to_customer'       => 'Order executed, waiting for customer confirmation',
    'order_not_waiting_confirmation'=> 'Order is not waiting for completion confirmation',
    'order_not_open'               => 'Order is no longer open',

    // Maintenance Services
    'not_maintenance_service'      => 'The selected service is not a maintenance service',

    // Technician Confirmation
    'technician_confirmed'         => 'Technician confirmed, work in progress',
    'technician_rejected'          => 'Technician rejected',

    // Completion and Review
    'completion_confirmed'         => 'Completion and review confirmed',

    // Balance and Payment
    'insufficient_balance'         => 'Insufficient balance',

    // Bids
    'bid_placed'                   => 'Bid placed successfully',
    'bid_already_placed'           => 'You have already placed a bid on this order',
    'bid_accepted'                 => 'Bid accepted, work will start',
    'bid_rejected'                 => 'Bid rejected',
    'bid_not_pending'              => 'The bid is not pending',
    'order_not_available_for_bids' => 'This order is not available for bids',

    // Special Orders
    'special_order_created'        => 'Special service order created',

    // Wallet and Payouts
    'payout_requested'             => 'Payout request sent for review',
    'payout_not_available_for_approval' => 'The request is not available for approval',
    'payout_approved'              => 'Payout request approved and amount deducted from technician balance',
    'payout_not_available_for_rejection' => 'The request is not available for rejection',
    'payout_rejected'              => 'Payout request rejected',

    // Debts and Limits
    'debt_limit_exceeded'          => 'You have exceeded the maximum debt limit. You cannot receive new orders.',
    'pay_debt_to_accept'           => 'You cannot accept new orders until you pay off your debt',
    'pay_debt_to_bid'              => 'You cannot place bids until you pay off your debt',

    // User Management (Admin)
    'user_added'                   => 'User added',
    'user_updated'                 => 'User updated',
    'user_deleted'                 => 'User deleted',
    'technician_approved'          => 'Technician activated',
    'technician_disapproved'       => 'Technician deactivated',
    'technician_blocked'           => 'Technician blocked',
    'technician_unblocked'         => 'Technician unblocked',
    'not_technician'               => 'User is not a technician',
    'tech_profile_not_found'       => 'Technician profile not found',

    // Service Management (Admin)
    'service_added'                => 'Service added successfully',
    'service_updated'              => 'Service updated',
    'service_deleted'              => 'Service deleted',

    // Content Management (Admin)
    'content_added'                => 'Content added',
    'content_updated'              => 'Content updated',
    'content_deleted'              => 'Content deleted',

    // Settings (Admin)
    'setting_updated'              => 'Setting updated',

    // General
    'unauthorized'                 => 'Unauthorized',
    'no_changes'                   => 'No changes to apply',
    'profile_updated'              => 'Profile updated successfully',
    'available'                    => 'You are now available to receive orders',
    'unavailable'                  => 'You are now unavailable',
];