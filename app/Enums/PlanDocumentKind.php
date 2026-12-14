<?php

namespace App\Enums;

/** What is sent for each program: the proposal (kertas kerja) before it, and the report after it. */
enum PlanDocumentKind: string
{
    case Proposal = 'proposal';
    case Report = 'report';

    public function label(): string
    {
        return __("ui.action_plans.kind.{$this->value}");
    }
}
