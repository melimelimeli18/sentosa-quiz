<?php

namespace Tests\Feature;

use App\Filament\Resources\Subjects\SubjectResource;
use App\Models\Chapter;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSubjectAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_non_demo_users_can_change_subjects_and_chapters(): void
    {
        foreach ([true, false] as $isDemo) {
            $user = (new User)->forceFill(['id' => 1, 'is_demo' => $isDemo]);
            $this->actingAs($user);

            $this->assertSame(! $isDemo, SubjectResource::canCreate());
            $this->assertSame(! $isDemo, SubjectResource::canEdit(new Subject));
            $this->assertSame(! $isDemo, SubjectResource::canDelete(new Subject));
            $this->assertSame(! $isDemo, SubjectResource::canDeleteAny());
            $this->assertSame(! $isDemo, $user->can('update', new Chapter));
            $this->assertSame(! $isDemo, $user->can('delete', new Chapter));
        }
    }
}
