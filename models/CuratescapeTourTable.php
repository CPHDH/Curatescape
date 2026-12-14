<?php
class CuratescapeTourTable extends Omeka_Db_Table
{
	public function findItemsByTourId($tour_id)
	{
		$db = get_db();
		$itemTable = $this->getTable('Item');
		$select = $itemTable->getSelect();
		$iAlias = $itemTable->getTableAlias();
		$select->joinInner(array( 'ti' => $db->CuratescapeTourItem ),"ti.item_id = $iAlias.id", array('ordinal'));
		$select->where('ti.tour_id = ?', array( $tour_id ));
		$select->order('ti.ordinal ASC');
		return $itemTable->fetchObjects($select);
	}

	public function getSelect()
	{
		$select = parent::getSelect()
			->order(new Zend_Db_Expr('(curatescape_tours.ordinal = 0) ASC'))
			->order('curatescape_tours.ordinal ASC')
			->order('curatescape_tours.id ASC');
		$permissions = new Omeka_Db_Select_PublicPermissions('Curatescape_CuratescapeTours');
		$permissions->apply( $select, 'curatescape_tours', null );
		return $select;
	}

	public function applySearchFilters($select, $params)
	{
		parent::applySearchFilters($select, $params);
		foreach($params as $paramName => $paramValue) {
			if($paramValue === null || (is_string($paramValue) && trim($paramValue) === '')) continue;
			switch($paramName) {
				case 'tag':
				case 'tags':
					$this->filterByTags($select, $paramValue);
					break;
			}
		}
		return $select;
	}

	public function filterByTags($select, $tags)
	{
		if(!is_array($tags)){
			$tags = explode(get_option('tag_delimiter'), $tags);
		}
		$tags = array_filter(array_map('trim', $tags), 'strlen');
		$db = $this->getDb();
		foreach(array_values($tags) as $i => $tag){
			$select->joinInner(array("rt$i" => $db->RecordsTag), "rt$i.record_id = curatescape_tours.id AND rt$i.record_type = 'CuratescapeTour'", array())
				->joinInner(array("t$i" => $db->Tag), $db->quoteInto("t$i.id = rt$i.tag_id AND t$i.name = ?", $tag), array());
		}
	}
}
