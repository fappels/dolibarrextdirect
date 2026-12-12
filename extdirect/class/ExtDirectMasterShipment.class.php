<?PHP

/**
 * Copyright (C) 2026       Francis Appels <francis.appels@z-application.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 * or see http://www.gnu.org/
 */

/**
 *  \file       htdocs/extdirect/class/ExtDirectMasterShipment.class.php
 *  \brief      Sencha Ext.Direct master shipments remoting class
 */

require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';
require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
dol_include_once('/batchshipment/class/mastershipment.class.php');
dol_include_once('/extdirect/class/extdirect.class.php');
dol_include_once('/extdirect/class/ExtDirectFormProduct.class.php');
dol_include_once('/extdirect/class/ExtDirectProduct.class.php');

/** ExtDirectMasterShipment class
 * Class to access master shipments with CRUD methods to connect to Extjs or sencha touch using Ext.direct connector
 */
class ExtDirectMasterShipment extends MasterShipment
{
	/** @var User|null Dolibarr user object */
	private $_user;
	/** @var array<string> used constants */
	private $_masterShipmentConstants = array('BATCHSHIPMENT_TWO_STAGE_PICKING', 'BATCHSHIPMENT_ALLOW_PICKING_NOT_GROUPED');
	/** @var bool true if batchshipment module is enabled and user has read rights */
	private $_enabled = false;

	/**
	 * Constructor
	 *
	 * @param string $login user name
	 */
	public function __construct($login)
	{
		global $langs, $user, $db, $conf, $mysoc;

		if (!empty($login)) {
			if ((is_object($login) && get_class($db) == get_class($login)) || $user->id > 0 || $user->fetch('', $login, '', 1) > 0) {
				if (ExtDirect::checkDolVersion(0, '', '19.0')) {
					$user->getrights();
				} else {
					$user->loadRights();
				}
				$this->_enabled = isModEnabled('batchshipment') && isset($user->rights->batchshipment->mastershipment->read);
				$this->_user = $user;
				if (isset($this->_user->conf->MAIN_LANG_DEFAULT)) {
					$langs->setDefaultLang($this->_user->conf->MAIN_LANG_DEFAULT);
				} else {
					$langs->setDefaultLang(empty($conf->global->MAIN_LANG_DEFAULT) ? 'auto' : $conf->global->MAIN_LANG_DEFAULT);
				}
				// set global $mysoc required for price calculation
				$mysoc = new Societe($db);
				$mysoc->setMysoc($conf);
				$langs->load("main");
				$langs->load("dict");
				$langs->load("errors");
				$langs->load("sendings");
				$langs->load("products");
				$langs->load("stocks");
				$langs->load("productbatch");
				$langs->load("batchshipment@batchshipment");
				parent::__construct($db);
			}
		}
	}

	/**
	 * Load related constants
	 *
	 * @param stdClass $params filter with elements
	 *                         constant name of specific constant
	 *
	 * @return array<stdClass>|stdClass|int|string result data with specific constant value or error number/message
	 */
	public function readConstants(stdClass $params)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->read)) return PERMISSIONERROR;

		$results = ExtDirect::readConstants($this->db, $params, $this->_user, $this->_masterShipmentConstants);

		return $results;
	}

	/**
	 * public method to read available optionals (extra fields)
	 *
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function readOptionalModel()
	{
		if (!isset($this->db)) return CONNECTERROR;

		return ExtDirect::readOptionalModel($this);
	}

	/**
	 * public method to read optionals (extra fields) from database
	 *
	 * @param stdClass $param filter with elements:
	 *                        id Id of master shipment to load
	 *
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function readOptionals(stdClass $param)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->read)) return PERMISSIONERROR;
		$results = array();
		$id = 0;
		$object = new MasterShipment($this->db);

		if (isset($param->filter)) {
			foreach ($param->filter as $filter) {
				if ($filter->property == 'id') $id = $filter->value;
			}
		}

		if ($id > 0) {
			$extraFields = new ExtraFields($this->db);
			if (($result = $object->fetch($id, null, 0, 1)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
			if ($result > 0) {
				$object->fetch_optionals();
				$extraFields->fetch_name_optionals_label($this->table_element);
				$index = 1;
				if (empty($object->array_options)) {
					// create empty optionals to be able to add optionals
					$optionsArray = (!empty($extraFields->attributes[$this->table_element]['label']) ? $extraFields->attributes[$this->table_element]['label'] : null);
					if (is_array($optionsArray) && count($optionsArray) > 0) {
						foreach ($optionsArray as $name => $label) {
							$row = new stdClass;
							$row->id = $index++;
							$row->name = $name;
							$row->value = '';
							$row->object_id = $object->id;
							$row->object_element = $this->element;
							$row->raw_value = null;
							$results[] = $row;
						}
					}
				} else {
					foreach ($object->array_options as $key => $value) {
						$row = new stdClass;
						$name = substr($key, 8); // strip options_
						$row->id = $index++; // ExtJs needs id to be able to destroy records
						$row->name = $name;
						$row->value = $extraFields->showOutputField($name, $value, '', $this->table_element);
						$row->object_id = $object->id;
						$row->object_element = $this->element;
						$row->raw_value = $value;
						$results[] = $row;
					}
				}
			}
		}
		return $results;
	}

	/**
	 * public method to update optionals (extra fields) into database
	 *
	 * @param array<stdClass>|stdClass $params optionals
	 *
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function updateOptionals($params)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->write)) return PERMISSIONERROR;
		$paramArray = ExtDirect::toArray($params);
		$object = new MasterShipment($this->db);

		foreach ($paramArray as &$param) {
			if ($object->id != $param->object_id && ($result = $object->fetch($param->object_id, null, 0, 1)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
			$object->array_options['options_' . $param->name] = $param->raw_value;
		}
		if (($result = $object->insertExtraFields()) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
		if (is_array($params)) {
			return $paramArray;
		} else {
			return $paramArray[0];
		}
	}

	/**
	 * public method to add optionals (extra fields) into database
	 *
	 * @param array<stdClass>|stdClass $params optionals
	 *
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function createOptionals($params)
	{
		return $this->updateOptionals($params);
	}

	/**
	 * public method to delete optionals (extra fields) into database
	 *
	 * @param array<stdClass>|stdClass $params optionals
	 *
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function destroyOptionals($params)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->write)) return PERMISSIONERROR;
		$paramArray = ExtDirect::toArray($params);
		$object = new MasterShipment($this->db);

		foreach ($paramArray as &$param) {
			if ($object->id != $param->object_id && ($result = $object->fetch($param->object_id, null, 0, 1)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
		}
		if (($result = $object->deleteExtraFields()) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
		if (is_array($params)) {
			return $paramArray;
		} else {
			return $paramArray[0];
		}
	}

	/**
	 * Ext.direct method to Create master shipment
	 *
	 * @param array<stdClass>|stdClass $param object or object array with master shipment record
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function extCreate($param)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->write)) return PERMISSIONERROR;
		$paramArray = ExtDirect::toArray($param);

		foreach ($paramArray as &$params) {
			$object = new MasterShipment($this->db);
			// prepare fields
			$this->prepareFields($params, $object);

			if (($result = $object->create($this->_user)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
			$params->id = $object->id;
		}

		if (is_array($param)) {
			return $paramArray;
		} else {
			return $paramArray[0];
		}
	}

	/**
	 * Load master shipment from database into memory
	 *
	 * @param stdClass $params filter with elements:
	 *                         id  Id of master shipment to load
	 *                         ref Ref of master shipment to load
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function extRead(stdClass $params)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->read)) return PERMISSIONERROR;

		$results = array();
		$id = 0;
		$ref = '';
		$object = new MasterShipment($this->db);

		if (isset($params->filter)) {
			foreach ($params->filter as $filter) {
				if ($filter->property == 'id') $id = $filter->value;
				elseif ($filter->property == 'ref') $ref = $filter->value;
			}
		}

		if (($id > 0) || ($ref != '')) {
			$result = $object->fetch($id, $ref, 0, 1);
			if ($result < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
			if ($result > 0) {
				$row = $this->getData($object);
				array_push($results, $row);
			} else {
				return 0;
			}
		} else {
			return PARAMETERERROR;
		}

		return $results;
	}

	/**
	 * Ext.direct method to update master shipment
	 *
	 * @param array<stdClass>|stdClass $param object or object array with master shipment record
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function extUpdate($param)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->write)) return PERMISSIONERROR;

		$paramArray = ExtDirect::toArray($param);

		foreach ($paramArray as &$params) {
			if ($params->id) {
				$object = new MasterShipment($this->db);
				$result = $object->fetch($params->id);
				if ($result < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
				if ($result > 0) {
					$this->prepareFields($params, $object);
					// update fields
					if (($result = $object->update($this->_user)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
					// handle status transitions
					if (isset($params->status_id) && $params->status_id != $object->status) {
						switch ((int) $params->status_id) {
							case MasterShipment::STATUS_DRAFT:
								$result = $object->setDraft($this->_user);
								break;
							case MasterShipment::STATUS_VALIDATED:
								if ($object->status == MasterShipment::STATUS_DRAFT) {
									$result = $object->validate($this->_user);
								} else {
									$result = $object->setValidated($this->_user);
								}
								break;
							case MasterShipment::STATUS_PICKED:
								if ($object->status == MasterShipment::STATUS_VALIDATED) {
									$result = $object->validatePicked($this->_user);
								} else {
									$result = $object->setPicked($this->_user);
								}
								break;
							case MasterShipment::STATUS_SHIPMENTONPROCESS:
								$result = $object->validateLoaded($this->_user);
								break;
							case MasterShipment::STATUS_CLOSED:
								$result = $object->close($this->_user);
								break;
							case MasterShipment::STATUS_CANCELED:
								$result = $object->cancel($this->_user);
								break;
							default:
								break;
						}
					}
				}
				if ($result < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
			} else {
				return PARAMETERERROR;
			}
		}
		if (is_array($param)) {
			return $paramArray;
		} else {
			return $paramArray[0];
		}
	}

	/**
	 * Ext.direct method to destroy master shipment
	 *
	 * @param array<stdClass>|stdClass $param object or object array with master shipment record
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function extDestroy($param)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->delete)) return PERMISSIONERROR;

		$paramArray = ExtDirect::toArray($param);

		foreach ($paramArray as &$params) {
			if ($params->id) {
				$object = new MasterShipment($this->db);
				$result = $object->fetch($params->id, null, 0, 1);
				if ($result < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
				if ($result > 0) {
					if (($result = $object->delete($this->_user)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
				}
			} else {
				return PARAMETERERROR;
			}
		}
		if (is_array($param)) {
			return $paramArray;
		} else {
			return $paramArray[0];
		}
	}

	/**
	 * Ext.direct method to upload file for master shipment object
	 *
	 * @param array<stdClass>|stdClass $params object or object array with uploaded file(s)
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function fileUpload($params)
	{
		global $conf;

		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->write)) return PERMISSIONERROR;
		$paramArray = ExtDirect::toArray($params);
		$dir = null;
		$object = new MasterShipment($this->db);
		$response = null;

		foreach ($paramArray as &$param) {
			if (isset($param['extTID'])) {
				$id = $param['extTID'];
				if ($object->fetch($id, null, 0, 1) > 0) {
					$dir = $conf->batchshipment->dir_output . "/mastershipment/" . dol_sanitizeFileName($object->ref);
				} else {
					$response = PARAMETERERROR;
					break;
				}
			} elseif (isset($param['file']) && isset($dir)) {
				$response = ExtDirect::fileUpload($param, $dir);
			} else {
				$response = PARAMETERERROR;
				break;
			}
		}
		return $response;
	}

	/**
	 * public method to read a list of master shipments
	 *
	 * @param stdClass $params to filter on status, ref, customer and content
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function extList(stdClass $params)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!$this->_enabled) return NOTENABLEDERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->read)) return PERMISSIONERROR;
		$result = new stdClass;
		$data = array();

		$statusFilter = array();
		$ref = null;
		$customerId = 0;
		$contentFilter = null;
		$activity_name = null;
		$limit = null;
		$start = null;
		$total = 0;
		$includeTotal = true;

		if (isset($params->limit)) {
			$limit = $params->limit;
			$start = $params->start;
		}
		if (isset($params->include_total)) {
			$includeTotal = $params->include_total;
		}

		if (isset($params->filter)) {
			foreach ($params->filter as $filter) {
				if ($filter->property == 'status_id') $statusFilter[] = (int) $filter->value;
				elseif ($filter->property == 'ref') $ref = $filter->value;
				elseif ($filter->property == 'customer_id') $customerId = (int) $filter->value;
				elseif ($filter->property == 'content') $contentFilter = $filter->value;
				elseif ($filter->property == 'activity_name') $activity_name = $filter->value;
			}
		}

		$sqlFields = "SELECT ms.rowid, ms.ref, ms.label, ms.status, ms.fk_soc, ms.fk_entrepot, ms.date_creation, ms.date_delivery, ms.tracking_number, s.nom, ea.status as activity_status";
		$sqlFrom = " FROM " . MAIN_DB_PREFIX . $this->table_element . " as ms";
		$sqlFrom .= " LEFT JOIN " . MAIN_DB_PREFIX . "societe as s ON ms.fk_soc = s.rowid";
		$sqlFrom .= ExtDirect::getActivityStatusJoin($this->db, 'ms', $activity_name); // latest extdirect activity status to check if locked
		$sqlWhere = " WHERE ms.entity IN (" . getEntity($this->element) . ")";

		if (count($statusFilter) > 0) {
			$sqlWhere .= " AND ms.status IN (" . $this->db->sanitize(implode(',', $statusFilter)) . ")";
		}
		if ($ref) {
			$sqlWhere .= " AND ms.ref = '" . $this->db->escape($ref) . "'";
		}
		if ($customerId > 0) {
			$sqlWhere .= " AND ms.fk_soc = " . ((int) $customerId);
		}
		if ($contentFilter) {
			$fields = array('ms.ref', 'ms.label', 's.nom');
			$sqlWhere .= " AND " . natural_search($fields, $contentFilter, 0, 1);
		}

		$sortFields = array(
			'status_id' => 'ms.status',
			'date_creation' => 'ms.date_creation',
			'ref' => 'ms.ref',
			'label' => 'ms.label',
			'customer' => 's.nom',
			'date_delivery' => 'ms.date_delivery',
			'tracking_number' => 'ms.tracking_number'
		);
		$sqlOrder = " ORDER BY ";
		$orders = array();
		if (!empty($params->sort)) {
			foreach ($params->sort as $sort) {
				if (!empty($sort->property) && isset($sortFields[$sort->property])) {
					$orders[] = $sortFields[$sort->property] . ' ' . ((isset($sort->direction) && dol_strtoupper($sort->direction) == 'DESC') ? 'DESC' : 'ASC');
				}
			}
		}
		$sqlOrder .= count($orders) > 0 ? implode(',', $orders) : "ms.date_creation DESC";

		$sqlLimit = $limit ? $this->db->plimit($limit, $start) : '';

		if ($includeTotal) {
			$resql = $this->db->query('SELECT COUNT(*) as total' . $sqlFrom . $sqlWhere);
			if ($resql) {
				$obj = $this->db->fetch_object($resql);
				$total = $obj->total;
				$this->db->free($resql);
			} else {
				return SQLERROR;
			}
		}

		$resql = $this->db->query($sqlFields . $sqlFrom . $sqlWhere . $sqlOrder . $sqlLimit);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			for ($i = 0; $i < $num; $i++) {
				$obj = $this->db->fetch_object($resql);
				$row = new stdClass;
				$row->id              = (int) $obj->rowid;
				$row->ref             = $obj->ref;
				$row->label           = $obj->label;
				$row->customer        = $obj->nom;
				$row->customer_id     = (int) $obj->fk_soc;
				$row->warehouse_id    = (int) $obj->fk_entrepot;
				$row->status_id       = (int) $obj->status;
				$row->statusdisplay   = html_entity_decode($this->LibStatut($obj->status, 1));
				$row->date_creation   = $this->db->jdate($obj->date_creation);
				$row->date_delivery   = $this->db->jdate($obj->date_delivery);
				$row->tracking_number = $obj->tracking_number;
				$row->status          = $obj->activity_status;
				array_push($data, $row);
			}
			$this->db->free($resql);
			if ($includeTotal) {
				$result->total = $total;
				$result->data = $data;
				return $result;
			} else {
				return $data;
			}
		} else {
			return SQLERROR;
		}
	}

	/**
	 * public method to read a list of statusses
	 *
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function readStatus()
	{
		if (!isset($this->db)) return CONNECTERROR;
		$results = array();
		$statusList = array(
			self::STATUS_DRAFT,
			self::STATUS_VALIDATED,
			self::STATUS_PICKED,
			self::STATUS_SHIPMENTONPROCESS,
			self::STATUS_CLOSED,
			self::STATUS_CANCELED
		);
		foreach ($statusList as $status) {
			$result = $this->LibStatut($status, 1);
			if (!empty($result)) {
				$row = new stdClass;
				$row->id = $status;
				$row->status = html_entity_decode($result);
				array_push($results, $row);
			}
		}
		return $results;
	}

	/**
	 * Load lines from master shipment
	 *
	 * @param stdClass $params filter with elements:
	 *                         origin_id  Id of master shipment to load lines from
	 *                         product_id Id of product to filter on
	 *                         barcode    barcode of product to filter on
	 *                         photo_size format size of photo 'mini', 'small' or 'full'
	 *                         content    search in product ref, label, barcode and batch
	 * @return array<stdClass>|stdClass|int|string|null result data, error number/message, or null
	 */
	public function extReadLines(stdClass $params)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->read)) return PERMISSIONERROR;
		$result = new stdClass;
		$data = array();
		$origin_id = 0;
		$product_id = null;
		$photoSize = 'mini';
		$contentfilter = null;
		$total = 0;
		$object = new MasterShipment($this->db);
		$product = new ExtDirectProduct($this->_user->login);

		$includeTotal = true;
		$limit = null;
		$start = null;

		if (isset($params->limit)) {
			$limit = $params->limit;
			$start = $params->start;
		}
		if (isset($params->include_total)) {
			$includeTotal = $params->include_total;
		}

		if (isset($params->filter)) {
			foreach ($params->filter as $filter) {
				if ($filter->property == 'origin_id') $origin_id = $filter->value;
				elseif ($filter->property == 'product_id') $product_id = $filter->value;
				elseif ($filter->property == 'barcode') {
					$idArray = $product->fetchIdFromBarcode($filter->value);
					$product_id = $idArray['product'];
				} elseif ($filter->property == 'photo_size' && !empty($filter->value)) $photoSize = $filter->value;
				elseif ($filter->property == 'content' && !empty($filter->value)) $contentfilter = $filter->value;
			}
		}

		if ($origin_id > 0) {
			if (($res = $object->fetch($origin_id, null, 0, 1)) < 0) return ExtDirect::getDolError($res, $object->errors, $object->error);
			if ($res == 0) return 0;
			$sqlFields = 'SELECT md.rowid as id, md.fk_mastershipment, md.fk_product, md.fk_entrepot, md.fk_productbatch, md.fk_productlot,';
			$sqlFields .= ' md.qty, md.qty_pick, md.qty_load, md.fk_commande, md.fk_commande_line, md.fk_expedition, md.fk_expedition_line,';
			$sqlFields .= ' md.status, md.comment, md.position, pb.batch';
			$sqlFrom = ' FROM ' . MAIN_DB_PREFIX . 'batchshipment_mastershipmentdet as md';
			$sqlFrom .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'product_batch as pb ON md.fk_productbatch = pb.rowid';
			if ($contentfilter) {
				$sqlFrom .= ' LEFT JOIN ' . MAIN_DB_PREFIX . 'product as p ON md.fk_product = p.rowid';
			}
			$sqlWhere = ' WHERE md.fk_mastershipment = ' . ((int) $origin_id);
			if (isset($product_id)) {
				$sqlWhere .= ' AND md.fk_product = ' . ((int) $product_id);
			}
			if ($contentfilter) {
				$fields = array('p.ref', 'p.label', 'pb.batch', 'p.barcode');
				$sqlWhere .= " AND " . natural_search($fields, $contentfilter, 0, 1);
			}

			$sqlOrder = ' ORDER BY md.position, md.rowid';
			$sqlLimit = $limit ? $this->db->plimit($limit, $start) : '';

			if ($includeTotal) {
				$resql = $this->db->query('SELECT COUNT(*) as total' . $sqlFrom . $sqlWhere);
				if ($resql) {
					$obj = $this->db->fetch_object($resql);
					$total = $obj->total;
					$this->db->free($resql);
				} else {
					return SQLERROR;
				}
			}

			$resql = $this->db->query($sqlFields . $sqlFrom . $sqlWhere . $sqlOrder . $sqlLimit);
			if ($resql) {
				$num = $this->db->num_rows($resql);
				for ($i = 0; $i < $num; $i++) {
					$line = $this->db->fetch_object($resql);
					$product->fetch($line->fk_product);
					array_push($data, $this->getLineData($line, $object, $product, $photoSize));
				}
				$this->db->free($resql);
			} else {
				return SQLERROR;
			}
			if (!empty($params->sort)) $data = ExtDirect::resultSort($data, $params->sort);
			if ($includeTotal) {
				$result->total = $total;
				$result->data = $data;
				return $result;
			} else {
				return $data;
			}
		}
		return PARAMETERERROR;
	}

	/**
	 * Ext.direct method to Create master shipment lines
	 *
	 * @param array<stdClass>|stdClass $param object or object array with master shipment line record
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function extCreateLines($param)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->write)) return PERMISSIONERROR;
		$paramArray = ExtDirect::toArray($param);

		foreach ($paramArray as &$params) {
			if ($params->origin_id > 0) {
				$line = new MasterShipmentLine($this->db);
				$this->prepareLineFields($params, $line);
				$line->fk_mastershipment = $params->origin_id;
				if (($result = $line->create($this->_user)) < 0) return ExtDirect::getDolError($result, $line->errors, $line->error);
				$params->line_id = $line->id;
				$params->id = $line->id;
				if (($result = $this->recalculate($params->origin_id)) < 0) return $result;
			} else {
				return PARAMETERERROR;
			}
		}

		if (is_array($param)) {
			return $paramArray;
		} else {
			return $paramArray[0];
		}
	}

	/**
	 * Ext.direct method to update master shipment lines
	 *
	 * @param array<stdClass>|stdClass $param object or object array with master shipment line record
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function extUpdateLines($param)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->write)) return PERMISSIONERROR;
		$paramArray = ExtDirect::toArray($param);

		foreach ($paramArray as &$params) {
			if ($params->line_id > 0) {
				$line = new MasterShipmentLine($this->db);
				if (($result = $line->fetch($params->line_id)) < 0) return ExtDirect::getDolError($result, $line->errors, $line->error);
				$diff = $this->prepareLineFields($params, $line);
				if ($diff) {
					if (($result = $line->update($this->_user)) < 0) return ExtDirect::getDolError($result, $line->errors, $line->error);
					if (($result = $this->recalculate($line->fk_mastershipment)) < 0) return $result;
				}
			} else {
				return PARAMETERERROR;
			}
		}

		if (is_array($param)) {
			return $paramArray;
		} else {
			return $paramArray[0];
		}
	}

	/**
	 * Ext.direct method to destroy master shipment lines
	 *
	 * @param array<stdClass>|stdClass $param object or object array with master shipment line record
	 * @return array<stdClass>|stdClass|int|string result data or error number/message
	 */
	public function extDestroyLines($param)
	{
		if (!isset($this->db)) return CONNECTERROR;
		if (!isset($this->_user->rights->batchshipment->mastershipment->write)) return PERMISSIONERROR;
		$paramArray = ExtDirect::toArray($param);

		foreach ($paramArray as &$params) {
			$lineId = isset($params->line_id) ? $params->line_id : $params->id;
			if ($lineId > 0) {
				$line = new MasterShipmentLine($this->db);
				if (($result = $line->fetch($lineId)) < 0) return ExtDirect::getDolError($result, $line->errors, $line->error);
				if ($result > 0) {
					$object = new MasterShipment($this->db);
					if (($result = $object->fetch($line->fk_mastershipment, null, 0, 1)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
					// deleteLine also recalculates weight and value of master shipment
					if (($result = $object->deleteLine($this->_user, $lineId)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
				}
			} else {
				return PARAMETERERROR;
			}
		}

		if (is_array($param)) {
			return $paramArray;
		} else {
			return $paramArray[0];
		}
	}

	/**
	 * private method to recalculate weight and value of a master shipment after line changes
	 *
	 * @param int $id id of master shipment
	 * @return int|string <0 error number/message, >=0 if OK
	 */
	private function recalculate($id)
	{
		$object = new MasterShipment($this->db);
		if (($result = $object->fetch($id, null, 0, 1)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
		if ($result > 0 && ($result = $object->update($this->_user, 1)) < 0) return ExtDirect::getDolError($result, $object->errors, $object->error);
		return 0;
	}

	/**
	 * get data from master shipment object
	 *
	 * @param MasterShipment $object master shipment object
	 * @return stdClass object with data
	 */
	private function getData($object)
	{
		$data = new stdClass;

		$data->id                 = (int) $object->id;
		$data->ref                = $object->ref;
		$data->label              = $object->label;
		$data->customer_id        = (int) $object->fk_soc;
		$data->project_id         = (int) $object->fk_project;
		$data->warehouse_id       = (int) $object->fk_entrepot;
		$data->description        = $object->description;
		$data->note_public        = $object->note_public;
		$data->note_private       = $object->note_private;
		$data->value              = $object->value;
		$data->weight             = $object->weight;
		$data->weight_units       = $object->weight_units;
		$data->stock_mode         = (int) $object->stock_mode;
		$data->shipping_method_id = (int) $object->fk_shipping_method;
		$data->tracking_number    = $object->tracking_number;
		$data->date_creation      = $object->date_creation;
		$data->date_validation    = $object->date_validation;
		$data->date_pick          = $object->date_pick;
		$data->date_load          = $object->date_load;
		$data->date_ship          = $object->date_ship;
		$data->date_delivery      = $object->date_delivery;
		$data->date_modification  = $object->tms;
		$data->user_id            = (int) $object->fk_user_creat;
		$data->status_id          = (int) $object->status;
		$data->statusdisplay      = $object->getLibStatut(1);

		if ($object->fk_soc > 0) {
			$societe = new Societe($this->db);
			if ($societe->fetch($object->fk_soc) > 0) {
				$data->customer_name = $societe->name;
			}
		}

		return $data;
	}

	/**
	 * private method to copy ext fields into master shipment object
	 *
	 * @param stdClass       $params object with fields
	 * @param MasterShipment $object master shipment object to fill
	 * @return void
	 */
	private function prepareFields($params, MasterShipment $object)
	{
		isset($params->ref)                ? $object->ref                = $params->ref                : null;
		isset($params->label)              ? $object->label              = $params->label              : null;
		isset($params->customer_id)        ? $object->fk_soc             = $params->customer_id        : null;
		isset($params->project_id)         ? $object->fk_project         = $params->project_id         : null;
		isset($params->warehouse_id)       ? $object->fk_entrepot        = $params->warehouse_id       : null;
		isset($params->description)        ? $object->description        = $params->description        : null;
		isset($params->note_public)        ? $object->note_public        = $params->note_public        : null;
		isset($params->note_private)       ? $object->note_private       = $params->note_private       : null;
		isset($params->stock_mode)         ? $object->stock_mode         = $params->stock_mode         : null;
		isset($params->shipping_method_id) ? $object->fk_shipping_method = $params->shipping_method_id : null;
		isset($params->tracking_number)    ? $object->tracking_number    = $params->tracking_number    : null;
		isset($params->date_delivery)      ? $object->date_delivery      = $params->date_delivery      : null;
	}

	/**
	 * private method to copy ext line fields into master shipment line object
	 *
	 * @param stdClass            $params object with fields
	 * @param MasterShipmentLine  $line   line object with fields
	 * @return bool true if fields differ from current line values
	 */
	private function prepareLineFields($params, MasterShipmentLine &$line)
	{
		$diff = false;
		$diff = ExtDirect::prepareField($diff, $params, $line, 'product_id', 'fk_product');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'warehouse_id', 'fk_entrepot');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'productbatch_id', 'fk_productbatch');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'productlot_id', 'fk_productlot');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'qty', 'qty');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'qty_pick', 'qty_pick');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'qty_load', 'qty_load');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'order_id', 'fk_commande');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'order_line_id', 'fk_commande_line');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'shipment_id', 'fk_expedition');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'shipment_line_id', 'fk_expedition_line');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'status_id', 'status');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'comment', 'comment');
		$diff = ExtDirect::prepareField($diff, $params, $line, 'rang', 'position');
		return $diff;
	}

	/**
	 * get data from master shipment line
	 *
	 * @param Object            $object         line database object
	 * @param MasterShipment    $masterShipment master shipment object
	 * @param ExtDirectProduct  $product        product object
	 * @param string            $photoSize      format size of photo 'mini', 'small' or 'full'
	 * @return stdClass object with data
	 */
	private function getLineData($object, MasterShipment $masterShipment, ExtDirectProduct $product, $photoSize = '')
	{
		$data = new stdClass;

		$data->id               = (int) $object->id;
		$data->line_id          = (int) $object->id;
		$data->origin_id        = (int) $masterShipment->id;
		$data->product_id       = (int) $object->fk_product;
		$data->warehouse_id     = (int) $object->fk_entrepot;
		$data->productbatch_id  = (int) $object->fk_productbatch;
		$data->productlot_id    = (int) $object->fk_productlot;
		$data->batch            = $object->batch;
		$data->qty              = (float) $object->qty;
		$data->qty_pick         = (float) $object->qty_pick;
		$data->qty_load         = (float) $object->qty_load;
		$data->order_id         = (int) $object->fk_commande;
		$data->order_line_id    = (int) $object->fk_commande_line;
		$data->shipment_id      = (int) $object->fk_expedition;
		$data->shipment_line_id = (int) $object->fk_expedition_line;
		$data->status_id        = (int) $object->status;
		$data->comment          = $object->comment;
		$data->rang             = (int) $object->position;

		if ($product && $product->id > 0) {
			$data->ref_product    = $product->ref;
			$data->product_label  = $product->label;
			$data->product_desc   = $product->description;
			$data->product_type   = $product->type;
			$data->barcode        = $product->barcode ? $product->barcode : '';
			$data->barcode_type   = $product->barcode_type ? $product->barcode_type : 0;
			$data->barcode_with_checksum = $product->barcode ? $product->fetchBarcodeWithChecksum($product) : '';
			$data->unit_id        = $product->fk_unit;
			$data->has_photo      = 0;
			if (!empty($photoSize)) {
				$product->fetchPhoto($data, $photoSize);
			}
		}

		return $data;
	}
}
