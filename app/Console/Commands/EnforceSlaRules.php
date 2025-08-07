<?php

namespace App\Console\Commands;

use App\Services\SlaEnforcementService;
use Illuminate\Console\Command;

class EnforceSlaRules extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:enforce-sla 
                            {--dry-run : Show what would be done without making changes}
                            {--verbose : Show detailed output}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enforce SLA rules for tickets (escalation, auto-close, warnings)';

    /**
     * Execute the console command.
     */
    public function handle(SlaEnforcementService $slaService): int
    {
        $this->info('Starting SLA enforcement...');

        if ($this->option('dry-run')) {
            $this->warn('DRY RUN MODE - No changes will be made');
        }

        try {
            if ($this->option('dry-run')) {
                $results = $this->performDryRun($slaService);
            } else {
                $results = $slaService->enforceAllSlaRules();
            }

            $this->displayResults($results);

            if (!empty($results['errors'])) {
                $this->error('Some errors occurred during SLA enforcement:');
                foreach ($results['errors'] as $error) {
                    $this->error("Ticket {$error['ticket_id']}: {$error['error']}");
                }
                return Command::FAILURE;
            }

            $this->info('SLA enforcement completed successfully.');
            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('SLA enforcement failed: ' . $e->getMessage());
            
            if ($this->option('verbose')) {
                $this->error($e->getTraceAsString());
            }

            return Command::FAILURE;
        }
    }

    /**
     * Perform a dry run to show what would be done.
     */
    private function performDryRun(SlaEnforcementService $slaService): array
    {
        $results = [
            'escalated' => 0,
            'auto_closed' => 0,
            'warnings_sent' => 0,
            'errors' => [],
        ];

        // Get tickets approaching SLA
        $approachingSla = $slaService->getTicketsApproachingSla();
        $results['warnings_sent'] = count($approachingSla);

        if ($this->option('verbose') && !empty($approachingSla)) {
            $this->warn('Tickets approaching SLA:');
            foreach ($approachingSla as $item) {
                $ticket = $item['ticket'];
                $this->line("  - Ticket #{$ticket->id}: {$ticket->subject} ({$item['hours_remaining']}h remaining)");
            }
        }

        // Get tickets that have breached SLA
        $breachedSla = $slaService->getSlaBreach();
        $results['escalated'] = count($breachedSla);

        if ($this->option('verbose') && !empty($breachedSla)) {
            $this->warn('Tickets that would be escalated:');
            foreach ($breachedSla as $item) {
                $ticket = $item['ticket'];
                $this->line("  - Ticket #{$ticket->id}: {$ticket->subject} (breached by {$item['hours_breached']}h)");
            }
        }

        // Check for tickets that would be auto-closed
        $waitingCustomerTickets = \App\Models\Ticket::where('state', 'WAITING_CUSTOMER')
            ->where('updated_at', '<', now()->subHours(48))
            ->get();
        
        $results['auto_closed'] = $waitingCustomerTickets->count();

        if ($this->option('verbose') && $waitingCustomerTickets->count() > 0) {
            $this->warn('Tickets that would be auto-closed:');
            foreach ($waitingCustomerTickets as $ticket) {
                $hoursWaiting = $ticket->updated_at->diffInHours(now());
                $this->line("  - Ticket #{$ticket->id}: {$ticket->subject} (waiting {$hoursWaiting}h)");
            }
        }

        return $results;
    }

    /**
     * Display the results of SLA enforcement.
     */
    private function displayResults(array $results): void
    {
        $this->info('SLA Enforcement Results:');
        $this->table(
            ['Action', 'Count'],
            [
                ['Tickets Escalated', $results['escalated']],
                ['Tickets Auto-Closed', $results['auto_closed']],
                ['SLA Warnings Sent', $results['warnings_sent']],
                ['Errors', count($results['errors'])],
            ]
        );

        if ($results['escalated'] > 0) {
            $this->warn("⚠️  {$results['escalated']} tickets were escalated due to SLA breaches");
        }

        if ($results['auto_closed'] > 0) {
            $this->warn("🔒 {$results['auto_closed']} tickets were auto-closed (no customer response)");
        }

        if ($results['warnings_sent'] > 0) {
            $this->info("📧 {$results['warnings_sent']} SLA warning notifications were sent");
        }

        if (empty($results['errors']) && $results['escalated'] === 0 && $results['auto_closed'] === 0) {
            $this->info('✅ All tickets are within SLA compliance');
        }
    }
}
