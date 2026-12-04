<?php

namespace app\models;

/**
 * This is the ActiveQuery class for [[Foliage]].
 *
 * @see Foliage
 */
class FoliageQuery extends \yii\db\ActiveQuery
{
    /*public function active()
    {
        return $this->andWhere('[[status]]=1');
    }*/

    /**
     * {@inheritdoc}
     * @return Foliage[]|array
     */
    public function all($db = null)
    {
        return parent::all($db);
    }

    /**
     * {@inheritdoc}
     * @return Foliage|array|null
     */
    public function one($db = null)
    {
        return parent::one($db);
    }
}
