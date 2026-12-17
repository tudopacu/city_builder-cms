<?php

namespace tests\unit\models;

use app\models\Age;
use app\models\Item;
use app\models\Research;
use Codeception\Test\Unit;

class ResearchTest extends Unit
{
    public function testFinalAndBranchValidation()
    {
        $age = array_key_first(Age::getDropdownList());
        $root = Research::findOne(['age_id' => $age, 'parent_id' => null, 'branch_slot' => 1]);
        $this->assertNotNull($root);
        $child = Research::findOne(['parent_id' => $root->id]);
        $this->assertNotNull($child);

        $root->parent_id = $child->id;
        $this->assertFalse($root->validate());
        $this->assertTrue($root->hasErrors('parent_id'));

        $child->branch_slot = 4;
        $this->assertFalse($child->validate());
        $this->assertTrue($child->hasErrors('branch_slot'));

        $final = Research::findOne(['age_id' => $age, 'branch_slot' => null]);
        $this->assertTrue($final->validate());
        $final->item_id = $root->cost_item_id;
        $this->assertFalse($final->validate());
    }

    public function testMaterialCostsRoundTripAndRespectBranchOrder()
    {
        $age = array_key_first(Age::getDropdownList());
        $item = static function ($name) use ($age) {
            return Item::findOne(['name' => $name, 'age_id' => $age])->id;
        };
        $node = Research::findOne(['name' => 'Fire Control', 'age_id' => $age]);
        $branches = $item('Branches');
        $stones = $item('Cobbles');
        $unearned = $item('Sharp Flakes');

        $node->materialQuantities = [$branches => 5, $stones => 3, $unearned => 1];
        $this->assertFalse($node->save());
        $this->assertTrue($node->hasErrors('materialQuantities'));
        $node->materialQuantities = [$branches => 5, $stones => 3, $unearned => ''];
        $this->assertTrue($node->save());
        $node = Research::findOne($node->id);
        $this->assertEquals([$branches => 5, $stones => 3], $node->materialQuantities);
        $node->materialQuantities = [$stones => 2];
        $this->assertTrue($node->save());
        $this->assertEquals([$stones => 2], Research::findOne($node->id)->materialQuantities);
        foreach ([[], [$stones => '1.5'], [$branches => -1]] as $invalid) {
            $node->materialQuantities = $invalid;
            $this->assertFalse($node->save());
        }
    }

    public function testNewResourceMustHaveOneRewardAndReachablePayment()
    {
        $age = array_key_first(Age::getDropdownList());
        $root = Research::findOne(['age_id' => $age, 'parent_id' => null, 'branch_slot' => 1]);
        $item = new Item(['name' => 'Research test material', 'age_id' => $age, 'type' => 'raw']);
        $this->assertTrue($item->save());
        $node = new Research([
            'age_id' => $age, 'name' => 'Test material study', 'parent_id' => $root->id, 'branch_slot' => 3,
            'item_id' => $item->id, 'cost_item_id' => $root->cost_item_id, 'duration_seconds' => 3, 'cost_quantity' => 1,
        ]);
        $this->assertTrue($node->validate());
        $node->cost_item_id = $item->id;
        $this->assertFalse($node->validate());
        $this->assertTrue($node->hasErrors('cost_item_id'));
        $node->item_id = null;
        $this->assertFalse($node->validate());
        $this->assertTrue($node->hasErrors('item_id'));

        $node->item_id = $item->id;
        $node->cost_item_id = null;
        $node->materialQuantities = $root->materialQuantities;
        $this->assertTrue($node->save());
        $this->assertEquals($root->materialQuantities, Research::findOne($node->id)->materialQuantities);
    }
}
