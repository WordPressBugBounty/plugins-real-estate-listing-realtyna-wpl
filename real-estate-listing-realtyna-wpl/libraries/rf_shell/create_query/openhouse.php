<?php
/** no direct access **/
defined('_WPLEXEC') or die('Restricted access');

/**
 * sf_openhouse: listings with an open house in a date window (site timezone).
 *
 *   sf_openhouse=today | tomorrow | 7days
 *   sf_openhouse=range&sf_openhouse_start=YYYY-MM-DD&sf_openhouse_end=YYYY-MM-DD
 */
if($format == 'openhouse' and !$done_this)
{
	$done_this = true;

	/** sf_openhouse_start and sf_openhouse_end are read by sf_openhouse=range **/
	if(!in_array($table_column, ['start', 'end'], true))
	{
		$tz = wp_timezone();
		$start = null;
		$end = null;

		switch($value)
		{
			case 'today':
				$start = new DateTimeImmutable('today', $tz);
				$end = $start;
				break;

			case 'tomorrow':
				$start = new DateTimeImmutable('tomorrow', $tz);
				$end = $start;
				break;

			case '7days':
			case 'week':
				$start = new DateTimeImmutable('today', $tz);
				$end = $start->modify('+6 days');
				break;

			case 'range':
				$rawStart = trim((string)($vars['sf_openhouse_start'] ?? ''));
				$rawEnd = trim((string)($vars['sf_openhouse_end'] ?? ''));
				if(preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) and preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEnd))
				{
					$start = DateTimeImmutable::createFromFormat('!Y-m-d', $rawStart, $tz) ?: null;
					$end = DateTimeImmutable::createFromFormat('!Y-m-d', $rawEnd, $tz) ?: null;
					if($start and $end and $start > $end) list($start, $end) = [$end, $start];
				}
				break;
		}

		if($start and $end)
		{
			$listingKeys = $this->get_openhouse_listing_keys($start->format('Y-m-d'), $end->format('Y-m-d'));

			if(empty($listingKeys))
			{
				$query[] =['key' => 'raw', 'value' => "(ListingKey eq '__wpl_openhouse_no_match__')", 'compare' => '='];
			}
			else
			{
				$quoted = array_map(function($listingKey) {
					return "'" . str_replace("'", "''", $listingKey) . "'";
				}, $listingKeys);

				$query[] = ['key' => 'raw', 'value' => '(ListingKey in (' . implode(',', $quoted) . '))', 'compare' => '='];
			}
		}
	}
}
