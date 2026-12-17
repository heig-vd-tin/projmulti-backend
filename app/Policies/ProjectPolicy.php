<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProjectPolicy
{
    /** L'admin peut tout faire, quelle que soit la phase, sauf supprimer (mêmes règles d'année et de phase). */
    public function before(User $user, string $ability): ?bool
    {
        if ($ability === 'delete') {
            return null;
        }
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Project $project): bool
    {
        // Brouillon : visible seulement par son responsable.
        if (!$project->proposed && $user->id !== $project->owner_id) {
            return false;
        }
        // Les étudiants ne voient que les projets de l'année en cours.
        return !$user->isStudent() || $project->isCurrentYear();
    }

    public function createProject(User $user): Response
    {
        if (!$user->isTeacher()) {
            return Response::deny('Seuls les enseignants peuvent proposer un projet.');
        }
        if (Setting::phase() !== Setting::PHASE_PROJECTS) {
            return Response::deny('La saisie des projets est fermée.');
        }
        return Response::allow();
    }

    public function editProject(User $user, Project $project): Response
    {
        if ($user->id !== $project->owner_id) {
            return Response::deny("Vous n'êtes pas le responsable de ce projet.");
        }
        if (!$project->isCurrentYear()) {
            return Response::deny("Ce projet appartient à une année précédente. Dupliquez-le pour le reprendre cette année.");
        }
        if (Setting::phase() !== Setting::PHASE_PROJECTS) {
            return Response::deny('La saisie des projets est fermée.');
        }
        return Response::allow();
    }

    /**
     * Supprimer un projet : seulement du cours en cours et pendant la saisie des projets,
     * pour son responsable ou l'admin. Les archives ne se suppriment jamais.
     */
    public function delete(User $user, Project $project): Response
    {
        if (!$user->isAdmin() && $user->id !== $project->owner_id) {
            return Response::deny("Vous n'êtes pas le responsable de ce projet.");
        }
        if (!$project->isCurrentYear()) {
            return Response::deny("Ce projet appartient à une année précédente : les archives ne peuvent pas être supprimées.");
        }
        if (Setting::phase() !== Setting::PHASE_PROJECTS) {
            return Response::deny('La saisie des projets est fermée : le projet ne peut plus être supprimé.');
        }
        return Response::allow();
    }

    /** Reprendre un ancien projet dans l'année en cours. */
    public function duplicate(User $user, Project $project): Response
    {
        if ($user->id !== $project->owner_id) {
            return Response::deny("Vous n'êtes pas le responsable de ce projet.");
        }
        return $this->createProject($user);
    }
}
