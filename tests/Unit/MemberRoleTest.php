<?php

use App\Enums\AnnotationType;
use App\Enums\Department;
use App\Enums\MemberRole;

test('rights follow the table in the specification', function (MemberRole $role, bool $edit, bool $revision, bool $members, bool $plan) {
    expect($role->canEditScript())->toBe($edit)
        ->and($role->canCreateRevision())->toBe($revision)
        ->and($role->canManageMembers())->toBe($members)
        ->and($role->canPlan())->toBe($plan);
})->with([
    'admin' => [MemberRole::Admin, true, true, true, true],
    'director' => [MemberRole::Director, true, true, true, true],
    'writer' => [MemberRole::Writer, true, false, false, false],
    'department' => [MemberRole::Department, false, false, false, false],
    'actor' => [MemberRole::Actor, false, false, false, false],
]);

test('writers and up may place every annotation, actors none', function (AnnotationType $type) {
    expect(MemberRole::Admin->canAnnotate($type, null))->toBeTrue()
        ->and(MemberRole::Director->canAnnotate($type, null))->toBeTrue()
        ->and(MemberRole::Writer->canAnnotate($type, null))->toBeTrue()
        ->and(MemberRole::Actor->canAnnotate($type, null))->toBeFalse();
})->with(AnnotationType::cases());

test('a department may only place its own annotations', function (Department $department, array $allowed) {
    foreach (AnnotationType::cases() as $type) {
        expect(MemberRole::Department->canAnnotate($type, $department))->toBe(in_array($type, $allowed, true));
    }
})->with([
    'tech' => [Department::Tech, [AnnotationType::Light, AnnotationType::Sound, AnnotationType::Music]],
    'set' => [Department::Set, [AnnotationType::Set]],
    'props' => [Department::Props, [AnnotationType::Prop]],
    'band' => [Department::Band, []],
    'wardrobe' => [Department::Wardrobe, []],
]);
