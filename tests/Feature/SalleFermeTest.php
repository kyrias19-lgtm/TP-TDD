<?php

use App\Enums\Weekday;
use App\Models\Course;
use App\Models\Group;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);


test(' la liste est vide lorsqu’aucune salle n’est fermée', function () {
    $admin = User::factory()->admin()->create();
    Room::factory()->create(['name' => 'Amphi A', 'is_closed' => false]);

    $this->actingAs($admin)
        ->get(route('rooms.closed'))
        ->assertOk()
        ->assertSee('Aucune salle fermée.')
        ->assertDontSee('Amphi A');
});

test('un administrateur peut fermer une salle avec un motif et la voir dans la liste', function () {
    $admin = User::factory()->admin()->create();
    $room = Room::factory()->create(['name' => 'Salle 101', 'is_closed' => false]);

    $response = $this->actingAs($admin)
        ->patch(route('rooms.close', $room), [
            'closure_reason' => 'Inondation',
        ]);

    $response->assertRedirect(route('rooms.closed'));
    $this->assertDatabaseHas('rooms', [
        'id' => $room->id,
        'is_closed' => true,
        'closure_reason' => 'Inondation',
    ]);

    $this->actingAs($admin)
        ->get(route('rooms.closed'))
        ->assertOk()
        ->assertSee('Salle 101')
        ->assertSee('Inondation');
});

test('un administrateur peut rouvrir une salle fermée', function () {
    $admin = User::factory()->admin()->create();
    $room = Room::factory()->create([
        'name' => 'Salle 102',
        'is_closed' => true,
        'closure_reason' => 'Panne électrique',
    ]);

    $response = $this->actingAs($admin)
        ->patch(route('rooms.reopen', $room));

    $response->assertRedirect(route('rooms.closed'));
    $this->assertDatabaseHas('rooms', [
        'id' => $room->id,
        'is_closed' => false,
        'closure_reason' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('rooms.closed'))
        ->assertOk()
        ->assertDontSee('Salle 102');
});

test('un administrateur voit uniquement toutes les salles fermées avec leurs motifs', function () {
    $admin = User::factory()->admin()->create();

    Room::factory()->create([
        'name' => 'Salle Ouverte',
        'is_closed' => false,
    ]);
    Room::factory()->create([
        'name' => 'Labo Chimie',
        'is_closed' => true,
        'closure_reason' => 'Fuite de gaz',
    ]);
    Room::factory()->create([
        'name' => 'Amphi B',
        'is_closed' => true,
        'closure_reason' => 'Travaux',
    ]);

    $this->actingAs($admin)
        ->get(route('rooms.closed'))
        ->assertOk()
        ->assertSee('Labo Chimie')
        ->assertSee('Fuite de gaz')
        ->assertSee('Amphi B')
        ->assertSee('Travaux')
        ->assertDontSee('Salle Ouverte');
});

test('le motif de fermeture d’une salle ne peut pas dépasser 255 caractères', function () {
    $admin = User::factory()->admin()->create();
    $room = Room::factory()->create(['is_closed' => false]);

    $this->actingAs($admin)
        ->patch(route('rooms.close', $room), [
            'closure_reason' => str_repeat('a', 256),
        ])
        ->assertSessionHasErrors('closure_reason');

    $this->assertDatabaseHas('rooms', [
        'id' => $room->id,
        'is_closed' => false,
    ]);
});

test('fermer une salle échoue si le motif est vide ou absent', function () {
    $admin = User::factory()->admin()->create();
    $room = Room::factory()->create(['is_closed' => false]);

    $this->actingAs($admin)
        ->patch(route('rooms.close', $room), [
            'closure_reason' => '   ',
        ])
        ->assertSessionHasErrors('closure_reason');

    $this->assertDatabaseHas('rooms', [
        'id' => $room->id,
        'is_closed' => false,
    ]);
});

test('un utilisateur non connecté ne peut pas fermer, lister ou rouvrir une salle', function () {
    $room = Room::factory()->create();

    $this->get(route('rooms.closed'))->assertRedirect(route('login'));
    $this->patch(route('rooms.close', $room), ['closure_reason' => 'Travaux'])->assertRedirect(route('login'));
    $this->patch(route('rooms.reopen', $room))->assertRedirect(route('login'));
});

test('un professeur ne peut ni fermer ni rouvrir une salle', function () {
    $professor = User::factory()->professor()->create();
    $openRoom = Room::factory()->create(['is_closed' => false]);
    $closedRoom = Room::factory()->create(['is_closed' => true, 'closure_reason' => 'Travaux']);

    $this->actingAs($professor)
        ->patch(route('rooms.close', $openRoom), ['closure_reason' => 'Test prof'])
        ->assertForbidden();

    $this->actingAs($professor)
        ->patch(route('rooms.reopen', $closedRoom))
        ->assertForbidden();

    $this->assertDatabaseHas('rooms', ['id' => $openRoom->id, 'is_closed' => false]);
    $this->assertDatabaseHas('rooms', ['id' => $closedRoom->id, 'is_closed' => true]);
});

test('un étudiant ne peut ni fermer ni rouvrir une salle', function () {
    $student = User::factory()->student()->create();
    $openRoom = Room::factory()->create(['is_closed' => false]);
    $closedRoom = Room::factory()->create(['is_closed' => true, 'closure_reason' => 'Travaux']);

    $this->actingAs($student)
        ->patch(route('rooms.close', $openRoom), ['closure_reason' => 'Test étudiant'])
        ->assertForbidden();

    $this->actingAs($student)
        ->patch(route('rooms.reopen', $closedRoom))
        ->assertForbidden();

    $this->assertDatabaseHas('rooms', ['id' => $openRoom->id, 'is_closed' => false]);
    $this->assertDatabaseHas('rooms', ['id' => $closedRoom->id, 'is_closed' => true]);
});

test('un professeur ne peut pas programmer un cours dans une salle fermée', function () {
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    $closedRoom = Room::factory()->create([
        'is_closed' => true,
        'closure_reason' => 'Inondation',
    ]);

    $this->actingAs($professor)
        ->post(route('courses.store'), [
            'title' => 'Architecture Logicielle',
            'room_id' => $closedRoom->id,
            'group_id' => $group->id,
            'day_of_week' => Weekday::Monday->value,
            'start_time' => '08:00',
            'end_time' => '10:00',
        ])
        ->assertSessionHasErrors('room_id');

    $this->assertDatabaseCount('courses', 0);
});

test('un professeur ne peut pas déplacer un de ses cours dans une salle fermée', function () {
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    $openRoom = Room::factory()->create(['is_closed' => false]);
    $closedRoom = Room::factory()->create([
        'is_closed' => true,
        'closure_reason' => 'Travaux',
    ]);

    $course = Course::factory()
        ->for($professor, 'professor')
        ->create([
            'room_id' => $openRoom->id,
            'group_id' => $group->id,
            'day_of_week' => Weekday::Tuesday,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

    $this->actingAs($professor)
        ->put(route('courses.update', $course), [
            'title' => $course->title,
            'room_id' => $closedRoom->id,
            'group_id' => $group->id,
            'day_of_week' => Weekday::Tuesday->value,
            'start_time' => '10:00',
            'end_time' => '12:00',
        ])
        ->assertSessionHasErrors('room_id');

    $this->assertDatabaseHas('courses', [
        'id' => $course->id,
        'room_id' => $openRoom->id,
    ]);
});

test('un professeur peut de nouveau programmer un cours dès que l’administrateur rouvre la salle', function () {
    $admin = User::factory()->admin()->create();
    $professor = User::factory()->professor()->create();
    $group = Group::factory()->create();
    $room = Room::factory()->create(['is_closed' => false]);

    $this->actingAs($admin)
        ->patch(route('rooms.close', $room), ['closure_reason' => 'Panne climatisation']);

    $this->actingAs($professor)
        ->post(route('courses.store'), [
            'title' => 'TDD Laravel',
            'room_id' => $room->id,
            'group_id' => $group->id,
            'day_of_week' => Weekday::Wednesday->value,
            'start_time' => '14:00',
            'end_time' => '16:00',
        ])
        ->assertSessionHasErrors('room_id');

    $this->actingAs($admin)
        ->patch(route('rooms.reopen', $room));

    $this->actingAs($professor)
        ->post(route('courses.store'), [
            'title' => 'TDD Laravel',
            'room_id' => $room->id,
            'group_id' => $group->id,
            'day_of_week' => Weekday::Wednesday->value,
            'start_time' => '14:00',
            'end_time' => '16:00',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('courses', [
        'title' => 'TDD Laravel',
        'room_id' => $room->id,
    ]);
});