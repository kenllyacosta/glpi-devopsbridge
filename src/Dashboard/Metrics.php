<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Dashboard;

use GlpiPlugin\Devopsbridge\Sync\ObservedHierarchy;
use GlpiPlugin\Devopsbridge\Sync\ProcessStates;
use GlpiPlugin\Devopsbridge\Work\NodeState;
use InvalidArgumentException;

/** Aggregates already authorized facts; never queries a database or infers missing evidence. */
final class Metrics
{
    /** @var array<int,bool> */
    private array $tickets = [];
    /** @var array<int,bool> */
    private array $roots = [];
    /** @var array<string,int> */
    private array $counts = ['tickets' => 0, 'linked' => 0, 'pending_escalation' => 0, 'stories_open' => 0,
        'stories_completed' => 0, 'tasks_open' => 0, 'tasks_completed' => 0, 'pending_operations' => 0, 'held_operations' => 0];
    /** @var list<int> */
    private array $escalations = [];
    /** @var list<int> */
    private array $resolutions = [];
    private ?int $oldest = null;

    public function ticket(int $id, bool $linked, bool $closed, ?int $escalationSeconds, ?int $resolutionSeconds): void
    {
        if (
            $id < 1 || isset($this->tickets[$id]) || ($escalationSeconds !== null && $escalationSeconds < 0)
            || ($resolutionSeconds !== null && $resolutionSeconds < 0)
        ) {
            throw new InvalidArgumentException('Invalid dashboard ticket facts.');
        }
        $this->tickets[$id] = true;
        ++$this->counts['tickets'];
        $this->counts['linked'] += (int) $linked;
        $this->counts['pending_escalation'] += (int) (!$linked && !$closed);
        if ($escalationSeconds !== null) {
            $this->escalations[] = $escalationSeconds;
        }
        if ($resolutionSeconds !== null) {
            $this->resolutions[] = $resolutionSeconds;
        }
    }

    public function root(int $id, ?ObservedHierarchy $observation, ?ProcessStates $process, ?int $checkedAt): void
    {
        if (
            $id < 1 || (($observation === null) !== ($process === null))
            || ($observation !== null && ($checkedAt === null || $checkedAt < 1))
        ) {
            throw new InvalidArgumentException('Invalid dashboard observation facts.');
        }
        if (isset($this->roots[$id])) {
            return; // Shared tickets never multiply one canonical Work Item hierarchy.
        }
        if ($observation !== null && $process !== null) {
            $process->validate($observation);
        }
        $this->roots[$id] = $observation !== null;
        if ($observation === null || $process === null) {
            return;
        }
        $states = $process->completedStates();
        $completed = in_array($observation->parent->snapshot->state, $states[$observation->parent->type], true);
        ++$this->counts[$completed ? 'stories_completed' : 'stories_open'];
        foreach ($observation->children as $child) {
            $completed = in_array($child->snapshot->state, $states[$child->type], true);
            ++$this->counts[$completed ? 'tasks_completed' : 'tasks_open'];
        }
        $this->oldest = $this->oldest === null ? $checkedAt : min($this->oldest, $checkedAt);
    }

    /** @param list<string> $states */
    public function operations(array $states): void
    {
        $values = [];
        foreach ($states as $state) {
            $value = NodeState::tryFrom($state);
            if ($value === null) {
                throw new InvalidArgumentException('Unknown dashboard operation state.');
            }
            $values[] = $value;
        }
        foreach ($values as $value) {
            $this->counts['pending_operations'] += (int) ($value !== NodeState::COMPLETED);
            $this->counts['held_operations'] += (int) in_array($value, [NodeState::BLOCKED, NodeState::UNCERTAIN], true);
        }
    }

    /** @return array<string,int|float|null> */
    public function data(): array
    {
        return $this->counts + ['unobserved_roots' => count(array_filter($this->roots, static fn(bool $known): bool => !$known)),
            'oldest_observation' => $this->oldest,
            'mean_escalation_seconds' => $this->escalations === [] ? null : array_sum($this->escalations) / count($this->escalations),
            'mean_resolution_seconds' => $this->resolutions === [] ? null : array_sum($this->resolutions) / count($this->resolutions)];
    }
}
