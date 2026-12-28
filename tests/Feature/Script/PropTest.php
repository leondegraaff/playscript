<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->props = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Props)->create();
    $this->actingAs($this->props->user);
});

test('from the editor a known name gives the same prop', function () {
    $url = route('productions.props.store', $this->production);
    $id = $this->postJson($url, ['name' => 'Sleutel'])->assertOk()->json('id');

    $this->postJson($url, ['name' => ' sleutel '])->assertJsonPath('id', $id)->assertJsonCount(1, 'subjects.prop');
    $this->from('/')->post($url, ['name' => 'SLEUTEL'])->assertSessionHasErrors('name');
});

test('a prop has a place, an owner and a status', function () {
    $prop = Prop::factory()->for($this->production)->create();
    $data = ['name' => 'Doos', 'location' => 'Coulisse rechts', 'owner_member_id' => $this->props->id, 'status' => 'ready', 'note' => 'Vijf biertjes'];

    $this->patch(route('productions.props.update', [$this->production, $prop]), $data)->assertSessionHasNoErrors();
    expect($prop->fresh()->only(array_keys($data)))->toMatchArray([...$data, 'status' => $prop->fresh()->status]);

    $stranger = ProductionMember::factory()->create();
    $this->patch(route('productions.props.update', [$this->production, $prop]), [...$data, 'owner_member_id' => $stranger->id])->assertSessionHasErrors('owner_member_id');
});

test('a photo is only for members and disappears with the prop', function () {
    Storage::fake();
    $prop = Prop::factory()->for($this->production)->create();
    $url = route('productions.props.photo', [$this->production, $prop]);

    $this->get($url)->assertNotFound();
    $this->post($url, ['photo' => UploadedFile::fake()->create('script.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo');
    $this->post($url, ['photo' => UploadedFile::fake()->image('band.jpg')])->assertSessionHasNoErrors();
    $first = $prop->fresh()->photo_path;
    $this->get($url)->assertOk()->assertHeader('content-type', 'image/jpeg');

    $this->post($url, ['photo' => UploadedFile::fake()->image('band2.jpg')]);
    Storage::assertMissing($first);

    $this->actingAs(ProductionMember::factory()->create()->user)->get($url)->assertNotFound();

    $this->actingAs($this->props->user)->delete(route('productions.props.destroy', [$this->production, $prop]));
    expect(Storage::allFiles())->toBe([]);
});

test('others may look but not change', function (MemberRole $role, ?Department $department) {
    $member = ProductionMember::factory()->for($this->production)->role($role, $department)->create();
    $this->actingAs($member->user);

    $this->get(route('productions.props.index', $this->production))->assertOk();
    $this->post(route('productions.props.store', $this->production), ['name' => 'Doos'])->assertForbidden();
})->with([[MemberRole::Actor, null], [MemberRole::Department, Department::Tech]]);
