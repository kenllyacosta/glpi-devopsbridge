<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Sync;

/** Pure decision only. Never reads GLPI, contacts a provider, applies or acknowledges values. */
final class FieldReconciler
{
    public function plan(FieldPolicy $policy, FieldPoint $local, FieldPoint $remote, ?FieldBaseline $baseline): FieldDecision
    {
        if ($baseline !== null) {
            if (!hash_equals($policy->fingerprint, $baseline->policyFingerprint)) {
                return FieldDecision::hold('policy_changed');
            }
            if ($local->revision < $baseline->local->revision || $remote->revision < $baseline->remote->revision) {
                return FieldDecision::hold('out_of_order');
            }
            if (
                ($local->revision === $baseline->local->revision && $local->value !== $baseline->local->value)
                || ($remote->revision === $baseline->remote->revision && $remote->value !== $baseline->remote->value)
            ) {
                return FieldDecision::hold('revision_conflict');
            }
        }
        if ($policy->authority === FieldAuthority::MANUAL) {
            return FieldDecision::hold('manual_review');
        }
        $glpiSource = $policy->authority === FieldAuthority::GLPI;
        $source = $glpiSource ? $local : $remote;
        $target = $glpiSource ? $remote : $local;
        $mapping = $glpiSource ? $policy->toAzure : $policy->toGlpi;
        if (!$mapping->has($source->value)) {
            return FieldDecision::hold('unmapped');
        }
        $desired = $mapping->targetFor($source->value);
        if ($desired === $target->value) {
            return FieldDecision::unchanged();
        }
        if ($baseline === null) {
            return FieldDecision::hold('initial_review');
        }
        $sourceBefore = $glpiSource ? $baseline->local : $baseline->remote;
        $targetBefore = $glpiSource ? $baseline->remote : $baseline->local;
        $sourceChanged = $source->value !== $sourceBefore->value;
        // Any target-side revision advance requires review, including A -> B -> A.
        // A whole-item revision may also include unrelated edits: hold conservatively.
        $targetChanged = $target->value !== $targetBefore->value || $target->revision > $targetBefore->revision;
        if ($sourceChanged && $targetChanged) {
            return FieldDecision::hold('concurrent_changes');
        }
        if ($targetChanged) {
            return FieldDecision::hold('target_changed');
        }
        if (!$sourceChanged) {
            return FieldDecision::hold('baseline_diverged');
        }
        return FieldDecision::write($glpiSource ? 'to_azure' : 'to_glpi', $desired);
    }
}
