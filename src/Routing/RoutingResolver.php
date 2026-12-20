<?php

// SPDX-License-Identifier: GPL-3.0-or-later
namespace GlpiPlugin\Devopsbridge\Routing;

/** A local decision only. The caller must check the actor/ticket and refresh native grants. */
final class RoutingResolver
{
    /**
     * @param array<array-key, mixed> $leafToRoot Explicit verified classification ancestry.
     * @param array<array-key, mixed> $routes ClassificationRoute objects.
     * @param array<int, list<string>> $entityGrants Current connection:project grants, exact entity only.
     */
    public function resolve(
        int $entityId,
        array $leafToRoot,
        array $routes,
        array $entityGrants,
        ?RoutingTarget $triage = null,
        bool $customerRequired = false
    ): RoutingDecision {
        if ($entityId < 0 || count($leafToRoot) > 32 || count($routes) > 1024) {
            return new RoutingDecision(null, ['invalid_classification_path']);
        }
        foreach ($leafToRoot as $node) {
            if (!is_int($node) || $node < 1) {
                return new RoutingDecision(null, ['invalid_classification_path']);
            }
        }
        if (count(array_unique($leafToRoot, SORT_NUMERIC)) !== count($leafToRoot)) {
            return new RoutingDecision(null, ['invalid_classification_path']);
        }
        $validatedRoutes = [];
        foreach ($routes as $route) {
            if (!$route instanceof ClassificationRoute) {
                return new RoutingDecision(null, ['invalid_route_configuration']);
            }
            $validatedRoutes[] = $route;
        }
        $selected = null;
        $warnings = [];
        foreach ($leafToRoot as $node) {
            $matches = [];
            foreach ($validatedRoutes as $route) {
                if ($route->classificationId === $node && $route->target->entityId === $entityId) {
                    $matches[] = $route->target;
                }
            }
            if (count($matches) > 1) {
                return new RoutingDecision(null, ['ambiguous_route']);
            }
            if ($matches !== []) {
                $selected = $matches[0];
                break;
            }
        }
        if ($selected === null) {
            if ($triage === null) {
                return new RoutingDecision(null, ['classification_not_mapped']);
            }
            $selected = $triage;
            $warnings[] = 'explicit_triage_used';
        }
        if ($selected->entityId !== $entityId || !in_array($selected->scopeKey(), $entityGrants[$entityId] ?? [], true)) {
            return new RoutingDecision(null, ['entity_or_project_not_authorized']);
        }
        if (!$selected->active) {
            return new RoutingDecision(null, ['connection_inactive']);
        }
        if ($customerRequired && $selected->customerId === null) {
            return new RoutingDecision(null, ['customer_mapping_required']);
        }
        return new RoutingDecision($selected, [], $warnings);
    }
}
