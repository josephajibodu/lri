<?php

namespace App\Enums;

use App\Support\SiteSettings;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

/**
 * One permission per part of the admin. A role is a set of these, and someone sees only the parts their roles
 * allow. Super admins see everything, including parts added later.
 */
enum AdminPermission: string implements HasDescription, HasLabel
{
    case ViewDashboard = 'view dashboard';
    case ViewBalance = 'view balance';
    case ManageOrders = 'manage orders';
    case UseHeadsetDesk = 'use headset desk';
    case ManageTicketTypes = 'manage ticket types';
    case ManageCoupons = 'manage coupons';
    case SendReminders = 'send reminders';
    case SendEventEmails = 'send event emails';
    case ManageLinks = 'manage links';
    case ManagePaymentMethods = 'manage payment methods';
    case ManageBirthdays = 'manage birthdays';
    case ManageBarracksRegistrations = 'manage barracks registrations';
    case ManagePeople = 'manage people';
    case ManageWebhooks = 'manage webhooks';
    case ManageEmailTool = 'manage email tool';
    case ViewLogs = 'view logs';
    case ManageSettings = 'manage settings';

    public function getLabel(): string
    {
        return match ($this) {
            self::ViewDashboard => 'Sales dashboard',
            self::ViewBalance => 'Money in Bachs',
            self::ManageOrders => 'Orders',
            self::UseHeadsetDesk => 'Headset desk',
            self::ManageTicketTypes => 'Ticket types',
            self::ManageCoupons => 'Coupons',
            self::SendReminders => 'Abandoned orders',
            self::SendEventEmails => 'Event emails',
            self::ManageLinks => 'Tracked links',
            self::ManagePaymentMethods => 'Ways to pay',
            self::ManageBirthdays => 'Birthdays',
            self::ManageBarracksRegistrations => 'Barracks permits',
            self::ManagePeople => 'People and roles',
            self::ManageWebhooks => 'Webhooks',
            self::ManageEmailTool => 'Email tool',
            self::ViewLogs => 'Logs',
            self::ManageSettings => 'Settings',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::ViewDashboard => 'Money in, the checkout funnel, ways to pay and where visitors and buyers come from.',
            self::ViewBalance => 'On the dashboard: what Bachs holds right now, every withdrawal to the bank, and whether the two add up with sales.',
            self::ManageOrders => 'Every order with the buyer’s details, payments and journey. Can email tickets again, release disputed ones and mark test payments.',
            self::UseHeadsetDesk => 'Find tickets, fill in names and hand over headsets on the day.'.(SiteSettings::isOn(SiteSettings::HeadsetDeskOpen) ? '' : ' Hidden for now: only super admins can open it. Open it in Settings.'),
            self::ManageTicketTypes => 'Prices, ticket limits and when sales open.',
            self::ManageCoupons => 'Create coupons, see how much they’ve been used, and disable them.',
            self::SendReminders => 'See who left without paying, with their details, and email them a reminder to come back and finish.',
            self::SendEventEmails => 'Preview and send event emails, such as the final info before the run, to everyone with a ticket.',
            self::ManageLinks => 'Make a short link and QR code for each place the tickets are shared, and see how many taps each gets.',
            self::ManagePaymentMethods => 'Switch ways to pay on or off and choose the featured ones.',
            self::ManageBirthdays => 'Birthdays members have shared.',
            self::ManageBarracksRegistrations => 'Barracks permit sign-ups, and printing their forms.',
            self::ManagePeople => 'Invite and add people, and create roles and give them out. Only for people you trust with everything.',
            self::ManageWebhooks => 'Payment provider notifications, and replaying them.',
            self::ManageEmailTool => 'What was sent to the email tool, and sending again.',
            self::ViewLogs => 'The site’s technical error logs. The record of who changed what is only for super admins.',
            self::ManageSettings => 'The site’s switches, such as opening the headset desk or the barracks permit sign-up.',
        };
    }
}
