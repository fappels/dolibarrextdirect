<?php
/* Copyright (C) 2007-2012 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2012-2023 Francis Appels       <francis.appels@z-application.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 *  \file       extdirect/class/extdirect.class.php
 *  \ingroup    extdirect
 *  \brief      CRUD class file (Create/Read/Update/Delete) for table extdirect_user
 *              and some common functions
 *              Initialy built by build_class_from_table on 2012-12-29 16:55
 */

require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/product.lib.php'; // required for showing product units in pdf's from version 4.0
require_once DOL_DOCUMENT_ROOT.'/core/lib/images.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';

/**
 * Constant to return when there is a database connection error
 */
if (!defined("CONNECTERROR"))       define("CONNECTERROR", -1000);
/**
 * Constant to return when the dolibarr user has not the correct permissions
 */
if (!defined("PERMISSIONERROR"))    define("PERMISSIONERROR", -1001);
/**
 * Constant to return when there is a database sql statement error
 */
if (!defined("SQLERROR"))           define("SQLERROR", -1002);
/**
 * Constant to return when there was an error on updating data in the database
 */
if (!defined("UPDATEERROR"))        define("UPTADEERROR", -1003);
/**
 * Constant to return when there are missing or invalid parameters
 */
if (!defined("PARAMETERERROR"))     define("PARAMETERERROR", -1004);
/**
 * Constant to return when there is a vulnerability in the data
 */
if (!defined("VULNERABILITYERROR")) define("VULNERABILITYERROR", -1005);
/**
 * Constant to return when there a dolibarr version conflict
 */
if (!defined("COMPATIBILITYERROR")) define("COMPATIBILITYERROR", -1006);
/**
 * Constant to return when there is a unique field constraint error
 */
if (!defined("DUPLICATEERROR"))     define("DUPLICATEERROR", -1007);
/**
 * Constant to return when there is a dolibarr module not enabled
 */
if (!defined("NOTENABLEDERROR"))     define("NOTENABLEDERROR", -1008);

/**
 *  ExtDirect table CRUD and some common static functions
 */
class ExtDirect
{
	/** @var DoliDb */
	public $db;                         //!< To store db handler
	/** @var int|string */
	public $error;                          //!< To return error code (or message)
	/** @var array */
	public $errors = array();             //!< To return several error codes (or messages)

	/** @var int */
	public $id;

	/** @var int */
	public $fk_user;
	/** @var string */
	public $app_id;
	/** @var string */
	public $app_name;
	/** @var string */
	public $ack_id;
	/** @var string */
	public $requestid;
	/** @var string */
	public $datec = '';
	/** @var string */
	public $date_last_connect = '';
	/** @var string */
	public $dev_platform;
	/** @var string */
	public $dev_type;
	/** @var string */
	public $webview_name;
	/** @var string */
	public $webview_version;
	/** @var string */
	public $identify;
	/** @var int */
	public $inventory_mode;
	/** @var int */
	public $entity;
	// array with multiple records
	/** @var array */
	public $dataset = array();

	/**
	 *  Constructor
	 *
	 *  @param  DoliDb      $db      Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
		return 1;
	}

	/**
	 *  Create object into database
	 *
	 *  @param  User    $user        User that create
	 *  @param  int     $notrigger   0=launch triggers after, 1=disable triggers
	 *  @return int                  <0 if KO, Id of created object if OK
	 */
	public function create($user, $notrigger = 0)
	{
		global $conf, $langs;
		$error=0;

		if ($conf->global->DIRECTCONNECT_AUTO_ASIGN) {
			$this->fk_user = $conf->global->DIRECTCONNECT_AUTO_USER;
			$this->ack_id = uniqid('llx', true);
			if ($this->fk_user > 0 && !empty($conf->multicompany->enabled)) {
				require_once DOL_DOCUMENT_ROOT.'/user/class/user.class.php';
				$userEntity = new User($this->db);
				$userEntity->fetch($this->fk_user);
				$this->entity = $userEntity->entity;
			}
		}

		// Clean parameters

		if (isset($this->fk_user)) $this->fk_user=trim($this->fk_user);
		if (isset($this->app_id)) $this->app_id=trim($this->app_id);
		if (isset($this->app_name)) $this->app_name=trim($this->app_name);
		if (isset($this->ack_id)) $this->ack_id=trim($this->ack_id);
		if (isset($this->requestid)) $this->requestid=trim($this->requestid);
		if (isset($this->dev_platform)) $this->dev_platform=trim($this->dev_platform);
		if (isset($this->dev_type)) $this->dev_type=trim($this->dev_type);
		if (isset($this->webview_name)) $this->dev_type=trim($this->webview_name);
		if (isset($this->webview_version)) $this->dev_type=trim($this->webview_version);

		// Check parameters
		// Put here code to add control on parameters values

		// Insert request
		$sql = "INSERT INTO ".MAIN_DB_PREFIX."extdirect_user(";
		$sql.= "fk_user,";
		$sql.= "app_id,";
		$sql.= "app_name,";
		$sql.= "ack_id,";
		$sql.= "requestid,";
		$sql.= "datec,";
		$sql.= "date_last_connect,";
		$sql.= "dev_platform,";
		$sql.= "dev_type,";
		$sql.= "webview_name,";
		$sql.= "webview_version,";
		$sql.= "identify,";
		$sql.= "inventory_mode";
		if (!empty($conf->multicompany->enabled)) {
			$sql.= ",entity";
		}
		$sql.= ") VALUES (";
		$sql.= " ".(! isset($this->fk_user)?'NULL':"'".(int) $this->fk_user."'").",";
		$sql.= " ".(! isset($this->app_id)?'NULL':"'".$this->db->escape($this->app_id)."'").",";
		$sql.= " ".(! isset($this->app_name)?'NULL':"'".$this->db->escape($this->app_name)."'").",";
		$sql.= " ".(! isset($this->ack_id)?'NULL':"'".$this->db->escape($this->ack_id)."'").",";
		$sql.= " ".(! isset($this->requestid)?'NULL':"'".$this->db->escape($this->requestid)."'").",";
		$sql.= " '".$this->db->idate(dol_now())."',";
		$sql.= " '".$this->db->idate(dol_now())."',";
		$sql.= " ".(! isset($this->dev_platform)?'NULL':"'".$this->db->escape($this->dev_platform)."'").",";
		$sql.= " ".(! isset($this->dev_type)?'NULL':"'".$this->db->escape($this->dev_type)."'").",";
		$sql.= " ".(! isset($this->webview_name)?'NULL':"'".$this->db->escape($this->webview_name)."'").",";
		$sql.= " ".(! isset($this->webview_version)?'NULL':"'".$this->db->escape($this->webview_version)."'").",";
		$sql.= " ".(! isset($this->identify)?'NULL':"'".(int) $this->identify."'")."";
		$sql.= ", ".(! isset($this->inventory_mode)?'NULL':"'".(int) $this->inventory_mode."'")."";
		if (!empty($conf->multicompany->enabled)) {
			$sql.= ", ".(! isset($this->entity)?'NULL':"'".(int) $this->entity."'")."";
		}
		$sql.= ")";

		$this->db->begin();

		$resql=$this->db->query($sql);
		if (! $resql) {
			$error++; $this->errors[]="Error ".$this->db->lasterror();
		}

		if (! $error) {
			$this->id = $this->db->last_insert_id(MAIN_DB_PREFIX."extdirect_user");

			if (! $notrigger) {
				// Uncomment this and change MYOBJECT to your own tag if you
				// want this action call a trigger.

				//// Call triggers
				//include_once(DOL_DOCUMENT_ROOT . "/core/class/interfaces.class.php");
				//$interface=new Interfaces($this->db);
				//$result=$interface->run_triggers('MYOBJECT_CREATE',$this,$user,$langs,$conf);
				//if ($result < 0) { $error++; $this->errors=$interface->errors; }
				//// End call triggers
			}
		}

		// Commit or rollback
		if ($error) {
			foreach ($this->errors as $errmsg) {
				dol_syslog(get_class($this)."::create ".$errmsg, LOG_ERR);
				$this->error.=($this->error?', '.$errmsg:$errmsg);
			}
			$this->db->rollback();
			return -1*$error;
		} else {
			$this->db->commit();
			return $this->id;
		}
	}

	/**
	 *  Load all objects in memory from database
	 *
	 *  @param  string      $filter     where clause string
	 *  @param  string      $orderBy    order by string
	 *  @return int             <0 if KO, >0 if OK
	 */
	public function fetchList($filter = '', $orderBy = '')
	{
		global $conf;

		$sql = "SELECT";
		$sql.= " t.rowid,";

		$sql.= " t.fk_user,";
		$sql.= " t.app_id,";
		$sql.= " t.app_name,";
		$sql.= " t.ack_id,";
		$sql.= " t.requestid,";
		$sql.= " t.datec,";
		$sql.= " t.date_last_connect,";
		$sql.= " t.dev_platform,";
		$sql.= " t.dev_type,";
		$sql.= " t.webview_name,";
		$sql.= " t.webview_version,";
		$sql.= " t.identify";
		$sql.= ", t.inventory_mode";
		if (!empty($conf->multicompany->enabled)) {
			$sql.= ", t.entity";
		}

		$sql.= " FROM ".MAIN_DB_PREFIX."extdirect_user as t";
		if (!empty($filter)) {
			$sql.= " WHERE ".$filter;
		}
		if (!empty($orderBy)) {
			$sql.= " ORDER BY ".$orderBy;
		}

		$resql=$this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			$this->dataset=null;
			while ($i < $num) {
				$obj = $this->db->fetch_object($resql);
				$this->dataset[$i]['rowid']     = $obj->rowid;
				$this->dataset[$i]['fk_user']   = $obj->fk_user;
				$this->dataset[$i]['app_id']    = $obj->app_id;
				$this->dataset[$i]['app_name']  = $obj->app_name;
				$this->dataset[$i]['ack_id']    = $obj->ack_id;
				$this->dataset[$i]['requestid']     = $obj->requestid;
				$this->dataset[$i]['datec']     = $obj->datec;
				$this->dataset[$i]['date_last_connect'] = $obj->date_last_connect;
				$this->dataset[$i]['dev_platform']  = $obj->dev_platform;
				$this->dataset[$i]['dev_type']  = $obj->dev_type;
				$this->dataset[$i]['webview_name']  = $obj->webview_name;
				$this->dataset[$i]['webview_version']  = $obj->webview_version;
				$this->dataset[$i]['identify']  = $obj->identify;
				$this->dataset[$i]['inventory_mode']  = $obj->inventory_mode;
				if (!empty($conf->multicompany->enabled)) {
					$this->dataset[$i]['entity']  = $obj->entity;
				}
				$i++;
			}
			$this->db->free($resql);

			return 1;
		} else {
			$this->error="Error ".$this->db->lasterror();
			dol_syslog(get_class($this)."::read ".$this->error, LOG_ERR);
			return -1;
		}
	}

	/**
	 *  Load object in memory from database
	 *
	 *  @param  int     $id    rowid object
	 *  @param  string  $app_id    application id
	 *  @param  string  $ack_id    acknowledge id
	 *  @return int             <0 if KO, >0 if OK
	 */
	public function fetch($id = 0, $app_id = '', $ack_id = '')
	{
		global $conf;

		$sql = "SELECT";
		$sql.= " t.rowid,";
		$sql.= " t.fk_user,";
		$sql.= " t.app_id,";
		$sql.= " t.app_name,";
		$sql.= " t.ack_id,";
		$sql.= " t.requestid,";
		$sql.= " t.datec,";
		$sql.= " t.date_last_connect,";
		$sql.= " t.dev_platform,";
		$sql.= " t.dev_type,";
		$sql.= " t.webview_name,";
		$sql.= " t.webview_version,";
		$sql.= " t.identify";
		$sql.= ", t.inventory_mode";
		if (!empty($conf->multicompany->enabled)) {
			$sql.= ", t.entity";
		}

		$sql.= " FROM ".MAIN_DB_PREFIX."extdirect_user as t";
		if ($id) {
			$sql.= " WHERE t.rowid = ".$id;
		} elseif (!empty($app_id)) {
			$sql.= " WHERE t.app_id = '".$app_id."'";
		} elseif (!empty($ack_id)) {
			$sql.= " WHERE t.ack_id = '".$ack_id."'";
		} else {
			return PARAMETERERROR;
		}

		$resql=$this->db->query($sql);
		if ($resql) {
			if ($this->db->num_rows($resql)) {
				$obj = $this->db->fetch_object($resql);

				$this->id    = $obj->rowid;
				$this->fk_user = $obj->fk_user;
				$this->app_id = $obj->app_id;
				$this->app_name = $obj->app_name;
				$this->ack_id = $obj->ack_id;
				$this->requestid = $obj->requestid;
				$this->datec = $this->db->jdate($obj->datec);
				$this->date_last_connect = $this->db->jdate($obj->date_last_connect);
				$this->dev_platform = $obj->dev_platform;
				$this->dev_type = $obj->dev_type;
				$this->webview_name = $obj->webview_name;
				$this->webview_version = $obj->webview_version;
				$this->identify = $obj->identify;
				$this->inventory_mode = $obj->inventory_mode;
				if (!empty($conf->multicompany->enabled)) {
					$this->entity = $obj->entity;
				}
				$this->db->free($resql);
				return 1;
			} else {
				return 0;
			}
		} else {
			$this->error="Error ".$this->db->lasterror();
			dol_syslog(get_class($this)."::fetch ".$this->error, LOG_ERR);
			return -1;
		}
	}

	/**
	 *  Update object into database
	 *
	 *  @param  User    $user        User that modify
	 *  @param  int     $notrigger   0=launch triggers after, 1=disable triggers
	 *  @return int                  <0 if KO, >0 if OK
	 */
	public function update($user = 0, $notrigger = 0)
	{
		global $conf, $langs;
		$error=0;

		// Clean parameters
		if (isset($this->fk_user)) $this->fk_user=trim($this->fk_user);
		if (isset($this->app_id)) $this->app_id=trim($this->app_id);
		if (isset($this->app_name)) $this->app_name=trim($this->app_name);
		if (isset($this->ack_id)) $this->ack_id=trim($this->ack_id);
		if (isset($this->requestid)) $this->requestid=trim($this->requestid);
		if (isset($this->dev_platform)) $this->dev_platform=trim($this->dev_platform);
		if (isset($this->dev_type)) $this->dev_type=trim($this->dev_type);
		if (isset($this->webview_name)) $this->webview_name=trim($this->webview_name);
		if (isset($this->webview_version)) $this->webview_version=trim($this->webview_version);

		// Check parameters
		// Put here code to add control on parameters values

		// Update request
		$sql = "UPDATE ".MAIN_DB_PREFIX."extdirect_user SET";
		$sql.= " fk_user=".(isset($this->fk_user)?(int) $this->fk_user:"null").",";
		$sql.= " app_id=".(isset($this->app_id)?"'".$this->db->escape($this->app_id)."'":"null").",";
		$sql.= " app_name=".(isset($this->app_name)?"'".$this->db->escape($this->app_name)."'":"null").",";
		$sql.= " ack_id=".(isset($this->ack_id)?"'".$this->db->escape($this->ack_id)."'":"null").",";
		$sql.= " requestid=".(isset($this->requestid)?"'".$this->db->escape($this->requestid)."'":"null").",";
		$sql.= " datec=".(dol_strlen($this->datec)!=0 ? "'".$this->db->idate($this->datec)."'" : 'null').",";
		$sql.= " date_last_connect=".(dol_strlen($this->date_last_connect)!=0 ? "'".$this->db->idate($this->date_last_connect)."'" : 'null').",";
		$sql.= " dev_platform=".(isset($this->dev_platform)?"'".$this->db->escape($this->dev_platform)."'":"null").",";
		$sql.= " dev_type=".(isset($this->dev_type)?"'".$this->db->escape($this->dev_type)."'":"null").",";
		$sql.= " webview_name=".(isset($this->webview_name)?"'".$this->db->escape($this->webview_name)."'":"null").",";
		$sql.= " webview_version=".(isset($this->webview_version)?"'".$this->db->escape($this->webview_version)."'":"null").",";
		$sql.= " identify=".(isset($this->identify)?"'".(int) $this->identify."'":"null")."";
		$sql.= ", inventory_mode=".(isset($this->inventory_mode)?"'".(int) $this->inventory_mode."'":"null")."";
		if (!empty($conf->multicompany->enabled)) {
			$sql.= ", entity=".(isset($this->entity)?"'".(int) $this->entity."'":"null")."";
		}

		$sql.= " WHERE rowid=".$this->id;

		$this->db->begin();

		$resql = $this->db->query($sql);
		if (! $resql) {
			$error++; $this->errors[]="Error ".$this->db->lasterror();
		}

		if (! $error) {
			if (! $notrigger) {
				// Uncomment this and change MYOBJECT to your own tag if you
				// want this action call a trigger.

				//// Call triggers
				//include_once(DOL_DOCUMENT_ROOT . "/core/class/interfaces.class.php");
				//$interface=new Interfaces($this->db);
				//$result=$interface->run_triggers('MYOBJECT_MODIFY',$this,$user,$langs,$conf);
				//if ($result < 0) { $error++; $this->errors=$interface->errors; }
				//// End call triggers
			}
		}

		// Commit or rollback
		if ($error) {
			foreach ($this->errors as $errmsg) {
				dol_syslog(get_class($this)."::update ".$errmsg, LOG_ERR);
				$this->error.=($this->error?', '.$errmsg:$errmsg);
			}
			$this->db->rollback();
			return -1*$error;
		} else {
			$this->db->commit();
			return 1;
		}
	}


	/**
	 *  Delete object in database
	 *
	 *  @param  User    $user        User that delete
	 *  @param  int     $notrigger   0=launch triggers after, 1=disable triggers
	 *  @return int                  <0 if KO, >0 if OK
	 */
	public function delete($user, $notrigger = 0)
	{
		global $conf, $langs;
		$error=0;

		$this->db->begin();

		if (! $error) {
			if (! $notrigger) {
				// Uncomment this and change MYOBJECT to your own tag if you
				// want this action call a trigger.

				//// Call triggers
				//include_once(DOL_DOCUMENT_ROOT . "/core/class/interfaces.class.php");
				//$interface=new Interfaces($this->db);
				//$result=$interface->run_triggers('MYOBJECT_DELETE',$this,$user,$langs,$conf);
				//if ($result < 0) { $error++; $this->errors=$interface->errors; }
				//// End call triggers
			}
		}

		if (! $error) {
			$sql = "DELETE FROM ".MAIN_DB_PREFIX."extdirect_user";
			$sql.= " WHERE rowid=".$this->id;

			$resql = $this->db->query($sql);
			if (! $resql) {
				$error++;
				$this->errors[]="Error ".$this->db->lasterror();
			} else {
				// delete child table
				$sql = "DELETE FROM ".MAIN_DB_PREFIX."extdirect_activity";
				$sql.= " WHERE app_id = '".$this->db->escape($this->app_id)."'";

				$resql = $this->db->query($sql);
				if (! $resql) {
					$error++;
					$this->errors[]="Error ".$this->db->lasterror();
				}
			}
		}

		// Commit or rollback
		if ($error) {
			foreach ($this->errors as $errmsg) {
				dol_syslog(get_class($this)."::delete ".$errmsg, LOG_ERR);
				$this->error.=($this->error?', '.$errmsg:$errmsg);
			}
			$this->db->rollback();
			return -1*$error;
		} else {
			$this->db->commit();
			return 1;
		}
	}

	/**
	 *  Create a tooltip with connection details
	 *
	 *	@param	ExtDirect	$object						ExtDirect object
	 *	@param	string		$option						No options available
	 *  @param	int  		$notooltip					1=Disable tooltip
	 *  @param  string  	$morecss            		Add more css on link
	 *	@return	string								String with URL
	 */
	public function getNomUrl(ExtDirect $object, $option = '', $notooltip = 0, $morecss = '')
	{
		global $conf, $langs, $hookmanager;

		if (! empty($conf->dol_no_mouse_hover)) $notooltip=1;   // Force disable tooltips

		$result = '';

		$label = '<u>' . $langs->trans("ConnectionDetails") . '</u>';
		$label.= '<br>';
		$label.= '<b>' . $langs->trans('DevPlatform') . ':</b> ' . $object->dev_platform;
		$label.= '<br>';
		$label.= '<b>' . $langs->trans('DevType') . ':</b> ' . $object->dev_type;
		$label.= '<br>';
		$label.= '<b>' . $langs->trans('WebviewName') . ':</b> ' . $object->webview_name;
		$label.= '<br>';
		$label.= '<b>' . $langs->trans('WebviewVersion') . ':</b> ' . $object->webview_version;

		$linkclose='';
		if (empty($notooltip)) {
			if (! empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
				$label=$langs->trans("ConnectionDetails");
				$linkclose.=' alt="'.dol_escape_htmltag($label, 1).'"';
			}
			$linkclose.=' title="'.dol_escape_htmltag($label, 1).'"';
			$linkclose.=' class="classfortooltip'.($morecss?' '.$morecss:'').'"';
		} else $linkclose = ($morecss?' class="'.$morecss.'"':'');

		$linkstart = '<a' . $linkclose . '>';
		$linkend='</a>';

		$result .= $linkstart;
		$result .= $object->requestid;

		$result .= $linkend;

		global $action;
		$hookmanager->initHooks(array('extdirectdao'));
		$parameters=array('id'=>$this->id, 'getnomurl'=>$result);
		$reshook=$hookmanager->executeHooks('getNomUrl', $parameters, $this, $action);    // Note that $action and $object may have been modified by some hooks
		if ($reshook > 0) $result = $hookmanager->resPrint;
		else $result .= $hookmanager->resPrint;

		return $result;
	}

	/**
	 * method to convert extdirect parameters to array of stdclass
	 *
	 * @param array<stdClass>|array<array>|stdClass $params can be array of stdclass or stdclass
	 *
	 * @return array<stdClass>|array<array> of array of stdClass or array of array
	 */
	public static function toArray($params)
	{

		if (is_object($params)) {
			$paramArray[0]=$params;
		} else {
			$paramArray=$params;
		}
		return $paramArray;
	}

	/**
	 * Push object to array, skipping if object with same 'id' already exists
	 *
	 * @param array $array The array to push to
	 * @param object $object The object to push
	 */
	public static function pushObjectIfIdNotExists(&$array, $object)
	{
		$exists = false;

		// Check if object has the id property
		if (!isset($object->id)) {
			array_push($array, $object);
		} else {
			// Check if object with same id already exists
			foreach ($array as $item) {
				if ($item->id == $object->id) {
					$exists = true;
				}
			}

			if (! $exists) {
				array_push($array, $object);
			}
		}
	}

	/**
	 * method to check dolibarr compatibility
	 *
	 * @param int $validate 0 = return version, 1 = return validation
	 * @param string $minVersion >=
	 * @param string $maxVersion <=
	 *
	 * @return int|string validation 0 (not valid) or 1 (valid) or string with major.minor version
	 */
	public static function checkDolVersion($validate = 0, $minVersion = '', $maxVersion = '')
	{
		$dolVersion = versiondolibarrarray();
		$dolMajorMinorVersion = $dolVersion[0].'.'.$dolVersion[1];

		if ($validate) {
			$minVersion = '10.0';
			$maxVersion = '25.0'; // tested version
		}
		if (empty($minVersion) && empty($maxVersion)) {
			return $dolMajorMinorVersion;
		} else {
			if (empty($minVersion)) $minVersion = '10.0';
			if (empty($maxVersion)) $maxVersion = '25.0'; // debugging version
			if (version_compare($minVersion, $dolMajorMinorVersion, '<=') && version_compare($maxVersion, $dolMajorMinorVersion, '>=')) {
				return 1;
			} else {
				return 0;
			}
		}
	}

	/**
	 * method to get dolibarr error detail info
	 *
	 * @param int $errorCode dolibarr error code
	 * @param array $errors dolibarr errors array
	 * @param String $error dolibarr error string
	 *
	 * @return String translated errorstring
	 */
	public static function getDolError($errorCode, $errors = null, $error = null)
	{
		global $langs;
		$errorText = '';

		$langs->load("errors");
		$langs->load("main");
		$langs->load("orders");
		$langs->load("products");
		$langs->load("stocks");
		$langs->load("suppliers");
		$langs->load("users");
		$langs->load("commercial");
		$langs->load("companies");
		$langs->load("deliveries");
		$langs->load("categories");
		$langs->load("productbatch");
		$langs->load("sendings");
		$langs->load("mrp");

		if (is_array($errors) && (count($errors) > 0)) {
			foreach ($errors as $err) {
				$transError = $langs->trans($err);
				$errorText = $errorText . ' ' . $transError ? $transError : $err;
			}
		} elseif (is_string($error)) {
			$transError = $langs->trans($error);
			$errorText = $transError ? $transError : $error;
		} else {
			$errorText = strval($errorCode);
		}

		return $errorText;
	}

	/**
	 * static method to convert timestamp containing date and time to timestamp containing date only
	 *
	 * @param int $timestamp timestamp with time
	 *
	 * @return int timestamp without time
	 */
	public static function dateTimeToDate($timestamp)
	{
		if ($timestamp > 0) {
			$getDate = dol_getdate($timestamp);
			return dol_mktime(0, 0, 0, $getDate['mon'], $getDate['mday'], $getDate['year']);
		} else {
			return $timestamp;
		}
	}

	/**
	 * static method to copy field into dolibarr object element and check if changed
	 *
	 * @param boolean $diff diff status of param elements
	 * @param mixed $param object with fields
	 * @param mixed $object dolibarr object
	 * @param string $paramName param object field name, if null $param is value
	 * @param string $propertyName object property name, if null $object is value
	 * @param mixed $default default value
	 * @param mixed $paramIndex array index if paramName is array
	 * @param mixed $propertyIndex array index if propertyName is array
	 *
	 * @return boolean true if param $diff true or true on param element change
	 */
	public static function prepareField($diff, $param, $object, $paramName = null, $propertyName = null, $default = null, $paramIndex = null, $propertyIndex = null)
	{
		$epsilon = 0.00001;
		$paramValue = null;
		$propertyValue = null;
		if (!empty($propertyName) && isset($object->$propertyName)) {
			$propertyIndex ? (isset($object->{$propertyName}[$propertyIndex]) ? $propertyValue = $object->{$propertyName}[$propertyIndex] : null) : $propertyValue = $object->$propertyName;
		} elseif (!is_object($object)) {
			$propertyValue = $object;
		}

		if (!empty($paramName) && isset($param->$paramName)) {
			$paramIndex ? (isset($param->{$paramName}[$paramIndex]) ? $paramValue = $param->{$paramName}[$paramIndex] : null) : $paramValue = $param->$paramName;
		} elseif (!is_object($param)) {
			$paramValue = $param;
		}

		$propertySet = isset($propertyValue);
		if (is_numeric($paramValue) && (is_numeric($propertyValue) || (!isset($propertyValue)))) {
			$equal = (abs($propertyValue - $paramValue) < $epsilon);
			$paramSet = isset($paramValue);
		} else {
			$equal = ($paramValue == $propertyValue);
			// an explicitly empty param must also clear a property that is set
			$paramSet = !empty($paramValue) || ($propertySet && isset($paramValue));
		}
		if (!$paramSet && !$propertySet && isset($default)) {
			$propertyIndex ? $object->{$propertyName}[$propertyIndex] = $default : $object->$propertyName = $default;
		} elseif ($paramSet && (!$equal || !$propertySet)) {
			$propertyIndex ? $object->{$propertyName}[$propertyIndex] = $paramValue : $object->$propertyName = $paramValue;
			return true;
		}
		return $diff;
	}

	/**
	 *	Get SQL left join to retrieve the latest activity status of an object from the extdirect_activity table
	 *	The joined table alias is 'ea', the status is available as ea.status
	 *
	 *	@param	DoliDb			$db				Database handle
	 *	@param	string			$objectAlias	Alias (or table name) of the object table, the join is made on its rowid
	 *	@param	string|null		$activityName	Only consider activities with this name, to avoid matching an id of another object type. Null=any activity name
	 *	@return	string							SQL join clause to add to the FROM part
	 */
	public static function getActivityStatusJoin(DoliDb $db, $objectAlias, $activityName = null)
	{
		$sql = " LEFT JOIN " . MAIN_DB_PREFIX . "extdirect_activity AS ea ON ea.rowid = (";
		$sql .= "SELECT MAX(ea2.rowid) FROM " . MAIN_DB_PREFIX . "extdirect_activity AS ea2";
		$sql .= " WHERE ea2.activity_id = " . $db->sanitize($objectAlias) . ".rowid";
		if (isset($activityName)) {
			$sql .= " AND ea2.activity_name = '" . $db->escape($activityName) . "'";
		}
		$sql .= ")";
		return $sql;
	}

	/**
	 *	Load Dolibarr constants
	 *
	 *	@param			DoliDb		$db					Database handle
	 *	@param			stdClass	$params				filter with elements
	 *		                                            constant	name of specific constant
	 *  @param			user		$user				user
	 *  @param			array		$moduleConstants 	default module constants
	 *
	 *	@return			array<stdClass> of stdClass result data with specific constant value or module constants
	 */
	public static function readConstants(DoliDb $db, stdClass $params, user $user, $moduleConstants = array())
	{
		$constants =  array();
		$results = array();
		if (isset($params->filter)) $filter = $params->filter;
		$entity = ($user->entity > 0) ? $user->entity : 1;
		if (!empty($moduleConstants)) {
			$constants += $moduleConstants;
		}

		if (isset($filter)) {
			if ($filter->property == 'constant') {
				$row = new stdClass;
				$row->constant = $filter->value;
				$row->value = dolibarr_get_const($db, $filter->value, $entity);
				array_push($results, $row);
			}
		} else {
			foreach ($constants as $constant) {
				$row = new stdClass;
				$row->constant = $constant;
				$row->value = dolibarr_get_const($db, $constant, $entity);
				array_push($results, $row);
			}
		}
		return $results;
	}

	/**
	 * Load available object Optionals (extra fields)
	 *
	 * @param   Object  $object to read model from
	 * @param   array   $visibilities     array of visibilities to show (1=visible on list and form, 2 = List only, 3=visible on form, 4=not visible on creation form, 5=list and view)
	 * 												Default is array(1,3,4,5) (2 is not in the list because we want to show fields that are at least on form view)
	 *
	 * @return array<stdClass> array result data
	 */
	public static function readOptionalModel($object, $visibilities = array(1, 3, 4, 5))
	{
		global $langs;

		$results = array();

		$extraFields = new ExtraFields($object->db);
		$optionalLabel = $extraFields->fetch_name_optionals_label($object->table_element);
		if (count($optionalLabel) > 0) {
			foreach ($optionalLabel as $name => $label) {
				// check if visible for form view
				$enabled = 1;
				if ($enabled && isset($extraFields->attributes[$object->table_element]['enabled'][$name])) {
					$enabled = dol_eval($extraFields->attributes[$object->table_element]['enabled'][$name], 1);
				}
				if ($enabled && isset($extraFields->attributes[$object->table_element]['list'][$name])) {
					$enabled = dol_eval($extraFields->attributes[$object->table_element]['list'][$name], 1);
				}

				$perms = 1;
				if ($perms && isset($extraFields->attributes[$object->table_element]['perms'][$name])) {
					$perms = dol_eval($extraFields->attributes[$object->table_element]['perms'][$name], 1);
				}
				if (empty($enabled)) {
					continue; // 0 = Never visible field
				}
				if (!is_numeric($enabled)) {
					continue; // not a numeric visibility, skip field
				}
				if (!in_array(abs($enabled), $visibilities)) {
					continue; // not in list of visibilities to show
				}
				if (empty($perms)) {
					continue; // 0 = Not visible
				}
				$row = new stdClass;
				$row->name = $name;
				($langs->trans($label) != $label) ? $row->label = $langs->trans($label) : $row->label = $label;
				$row->type = $extraFields->attributes[$object->table_element]['type'][$name];
				$row->visibility = $enabled;
				$row->default = $extraFields->attributes[$object->table_element]['default'][$name];
				$row->readonly = (abs($enabled) == 5) ? 1 : 0;
				$results[] = $row;
			}
		}
		return $results;
	}

	/**
	 * Upload file to ECM
	 *
	 * @param array     $param ExtDirect uploaded item
	 * @param String    $dir   destination folder
	 *
	 * @return array    ExtDirect response message
	 */
	public static function fileUpload($param, $dir)
	{
		global $conf, $langs, $maxwidthsmall, $maxheightsmall, $maxwidthmini, $maxheightmini, $quality;

		$langs->load("errors");
		$response = array(
			'success' => false,
			'message' => $langs->trans('ErrorFileNotUploaded') . ' - ' . $param['file']['name']
		);

		if (empty($conf->global->MAIN_UPLOAD_DOC)) {
			// block upload
			return $response;
		}

		if (is_array($param['file']) && is_uploaded_file($param['file']['tmp_name'])) {
			dol_mkdir($dir);
			if (@is_dir($dir)) {
				$newfile=$dir.'/'.dol_sanitizeFileName($param['file']['name']);
				$result = dol_move_uploaded_file($param['file']['tmp_name'], $newfile, 0, 0, $param['file']['error']);

				if (is_string($result)) {
					$errors[] = $result;
					$response['message'] = ExtDirect::getDolError($result, $errors) . ' - ' . $param['file']['name'];
				} elseif ($result < 0) {
					$errors[] = $langs->trans('ErrorFileNotUploaded');
					$response['message'] = ExtDirect::getDolError($result, $errors) . ' - ' . $param['file']['name'];
				} else {
					if (image_format_supported($newfile) > 0) {
						// Create thumbs
						$file_osencoded=dol_osencode($newfile);
						if (file_exists($file_osencoded)) {
							if (function_exists('getDefaultImageSizes')) {
								$tmparraysize = getDefaultImageSizes();
								$maxwidthsmall = $tmparraysize['maxwidthsmall'];
								$maxheightsmall = $tmparraysize['maxheightsmall'];
								$maxwidthmini = $tmparraysize['maxwidthmini'];
								$maxheightmini = $tmparraysize['maxheightmini'];
								$quality = $tmparraysize['quality'];
							}
							// Create small thumbs (Ratio is near 16/9)
							// Used on logon for example
							vignette($file_osencoded, $maxwidthsmall, $maxheightsmall, '_small', $quality);

							// Create mini thumbs (Ratio is near 16/9)
							// Used on menu or for setup page for example
							vignette($file_osencoded, $maxwidthmini, $maxheightmini, '_mini', $quality);
						}
					}
					$response = array(
						'success' => true,
						'message' => $langs->trans('FileUploaded') . ': ' . $param['file']['name']
					);
				}
			} else {
				$response['message'] = $langs->trans('ErrorFailedToWriteInDir', $dir);
			}
		} elseif ($param['file']['error'] == 1 || $param['file']['error'] == 2) {
			$response['message'] = $param['file']['name'] . ' ' . $langs->trans("ErrorFileSizeTooLarge");
		}
		return $response;
	}

	/**
	 * resultSort, sort result array on sort properties
	 *
	 * @param array $data result object array
	 * @param array $sorters array of sort properties
	 * @return array sorted result data
	 */
	public static function resultSort(array $data, array $sorters)
	{
		// convert object array to array of associative array
		foreach ($data as &$value) {
			$value = (array) $value;
		}
		// create args for php array_multisort
		$multisortArgs = array();
		foreach ($sorters as $sort) {
			if (!empty($sort->property)) {
				$tmp = array();
				foreach ($data as $key => $values) {
					$tmp[$key] = $values[$sort->property];
				}
				$multisortArgs[] = $tmp;
				if ($sort->direction == 'DESC') {
					$multisortArgs[] = SORT_DESC;
				} else {
					$multisortArgs[] = SORT_ASC;
				}
			}
		}
		$multisortArgs[] = &$data;
		// call php array_multisort and get sorted data
		call_user_func_array('array_multisort', $multisortArgs);
		$data = array_pop($multisortArgs);
		// convert array of associative array to object array
		foreach ($data as &$value) {
			$value = (object) $value;
		}
		return $data;
	}

	/**
	 *	Return select list of users for multicompany transverse mode
	 *
	 *  @param	string			$selected       User id and entity id in format 'id_entity' or user object of user preselected. If 0 or < -2, we use id of current user. If -1, keep unselected (if empty is allowed)
	 *  @param  string			$htmlname       Field name in form
	 *  @param  int|string		$show_empty     0=list with no empty value, 1=add also an empty value into list
	 *  @param  array			$exclude        Array list of users id to exclude
	 * 	@param	int				$disabled		If select list must be disabled
	 *  @param  array|string	$include        Array list of users id to include. User '' for all users or 'hierarchy' to have only supervised users or 'hierarchyme' to have supervised + me
	 * 	@return	string							HTML select string
	 *  @see select_dolgroups()
	 */
	public function selectdolusers($selected = '', $htmlname = 'userid', $show_empty = 0, $exclude = null, $disabled = 0, $include = '')
	{
		// phpcs:enable
		global $conf, $user, $langs, $hookmanager;

		// If no preselected user defined, we take current user
		if ((is_numeric($selected) && ($selected < -2 || empty($selected))) && empty($conf->global->SOCIETE_DISABLE_DEFAULT_SALESREPRESENTATIVE)) {
			$selected = $user->id;
		}

		if ($selected === '') {
			$selected = array();
		} elseif (!is_array($selected)) {
			$selected = array($selected);
		}

		$excludeUsers = null;
		$includeUsers = null;

		// Permettre l'exclusion d'utilisateurs
		if (is_array($exclude)) {
			$excludeUsers = implode(",", $exclude);
		}
		// Permettre l'inclusion d'utilisateurs
		if (is_array($include)) {
			$includeUsers = implode(",", $include);
		} elseif ($include == 'hierarchy') {
			// Build list includeUsers to have only hierarchy
			$includeUsers = implode(",", $user->getAllChildIds(0));
		} elseif ($include == 'hierarchyme') {
			// Build list includeUsers to have only hierarchy and current user
			$includeUsers = implode(",", $user->getAllChildIds(1));
		}

		$out = '';

		if (empty($conf->multicompany->enabled) || empty($conf->global->MULTICOMPANY_TRANSVERSE_MODE)) return $out;

		// Forge request to select users
		$sql = "SELECT DISTINCT u.rowid, u.lastname as lastname, u.firstname, u.statut as status, u.login, u.admin, ug.entity, u.photo";
		$sql .= ", e.label";
		$sql .= " FROM ".MAIN_DB_PREFIX."user as u";
		$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."usergroup_user as ug ON ug.fk_user = u.rowid";
		$sql .= " LEFT JOIN ".MAIN_DB_PREFIX."entity as e ON e.rowid = ug.entity";
		$sql .= " WHERE ((ug.entity > 0 AND e.label IS NOT NULL) OR ug.entity IS NULL)";
		if (!empty($user->socid)) {
			$sql .= " AND u.fk_soc = ".((int) $user->socid);
		}
		if (is_array($exclude) && $excludeUsers) {
			$sql .= " AND u.rowid NOT IN (".$this->db->sanitize($excludeUsers).")";
		}
		if ($includeUsers) {
			$sql .= " AND u.rowid IN (".$this->db->sanitize($includeUsers).")";
		}
		if (!empty($conf->global->USER_HIDE_INACTIVE_IN_COMBOBOX)) {
			$sql .= " AND u.statut <> 0";
		}

		//Add hook to filter on user (for exemple on usergroup define in custom modules)
		$reshook = $hookmanager->executeHooks('addSQLWhereFilterOnSelectUsers', array(), $this, $action);
		if (!empty($reshook)) {
			$sql .= $hookmanager->resPrint;
		}

		if (empty($conf->global->MAIN_FIRSTNAME_NAME_POSITION)) {	// MAIN_FIRSTNAME_NAME_POSITION is 0 means firstname+lastname
			$sql .= " ORDER BY u.statut DESC, u.firstname ASC, u.lastname ASC";
		} else {
			$sql .= " ORDER BY u.statut DESC, u.lastname ASC, u.firstname ASC";
		}

		dol_syslog(get_class($this)."::select_dolusers", LOG_DEBUG);

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			if ($num) {
				// do not use maxwidthonsmartphone by default. Set it by caller so auto size to 100% will work when not defined
				$out .= '<select class="flat minwidth200" id="'.$htmlname.'" name="'.$htmlname.'"'.($disabled ? ' disabled' : '').'>';
				if ($show_empty) {
					$textforempty = ' ';
					if (!empty($conf->use_javascript_ajax)) {
						$textforempty = '&nbsp;'; // If we use ajaxcombo, we need &nbsp; here to avoid to have an empty element that is too small.
					}
					if (!is_numeric($show_empty)) {
						$textforempty = $show_empty;
					}
					$out .= '<option class="optiongrey" value="'.($show_empty < 0 ? $show_empty : -1).'"'.((empty($selected) || in_array(-1, $selected)) ? ' selected' : '').'>'.$textforempty.'</option>'."\n";
				}

				$userstatic = new User($this->db);

				while ($i < $num) {
					$obj = $this->db->fetch_object($resql);

					$userstatic->id = $obj->rowid;
					$userstatic->lastname = $obj->lastname;
					$userstatic->firstname = $obj->firstname;
					$userstatic->photo = $obj->photo;
					$userstatic->statut = $obj->status; // deprecated
					$userstatic->status = $obj->status;
					$userstatic->entity = $obj->entity;
					$userstatic->admin = $obj->admin;

					$disableline = '';

					$labeltoshow = '';

					// $fullNameMode is 0=Lastname+Firstname (MAIN_FIRSTNAME_NAME_POSITION=1), 1=Firstname+Lastname (MAIN_FIRSTNAME_NAME_POSITION=0)
					$fullNameMode = 0;
					if (empty($conf->global->MAIN_FIRSTNAME_NAME_POSITION)) {
						$fullNameMode = 1; //Firstname+lastname
					}
					$labeltoshow .= $userstatic->getFullName($langs, $fullNameMode, -1);
					if (empty($obj->firstname) && empty($obj->lastname)) {
						$labeltoshow .= $obj->login;
					}

					// Complete name with more info
					$moreinfo = '';
					if (!empty($conf->global->MAIN_SHOW_LOGIN)) {
						$moreinfo .= ($moreinfo ? ' - ' : ' (').$obj->login;
					}
					if (!$obj->entity) {
						$moreinfo .= ($moreinfo ? ' - ' : ' (').$langs->trans("AllEntities");
					} else {
						$moreinfo .= ($moreinfo ? ' - ' : ' (').($obj->label ? $obj->label : $langs->trans("EntityNameNotDefined"));
					}
					$moreinfo .= ($moreinfo ? ')' : '');
					if ($disableline && $disableline != '1') {
						$moreinfo .= ' - '.$disableline; // This is text from $enableonlytext parameter
					}
					$labeltoshow .= $moreinfo;

					$out .= '<option value="'.$obj->rowid.'_'.($obj->entity ? $obj->entity : 0).'"';
					if ($disableline) {
						$out .= ' disabled';
					}
					if ((is_object($selected) && $selected->id == $obj->rowid) || (!is_object($selected) && in_array($obj->rowid.'_'.($obj->entity ? $obj->entity : 0), $selected))) {
						$out .= ' selected';
					}
					$out .= ' data-html="';
					$outhtml = '';
					// if (!empty($obj->photo)) {
					$outhtml .= $userstatic->getNomUrl(-3, '', 0, 1, 24, 1, 'login', '', 1).' ';
					// }
					$outhtml .= $labeltoshow;
					$out .= dol_escape_htmltag($outhtml);
					$out .= '">';
					$out .= $labeltoshow;
					$out .= '</option>';

					$i++;
				}
			} else {
				$out .= '<select class="flat" id="'.$htmlname.'" name="'.$htmlname.'" disabled>';
				$out .= '<option value="">'.$langs->trans("None").'</option>';
			}
			$out .= '</select>';

			if ($num) {
				// Enhance with select2
				include_once DOL_DOCUMENT_ROOT.'/core/lib/ajax.lib.php';
				$out .= ajax_combobox($htmlname);
			}
		} else {
			dol_print_error($this->db);
		}

		return $out;
	}

	/**
	* Return Url link of activity origin object
	*
	* @param int $origintype Type origin
	*
	* @return CommonObject
	*/
	public function getOrigin($origintype)
	{
		$origin = null;
		switch ($origintype) {
			case 'Order':
				require_once DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php';
				$origin = new Commande($this->db);
				break;
			case 'Picking':
				require_once DOL_DOCUMENT_ROOT.'/commande/class/commande.class.php';
				$origin = new Commande($this->db);
				break;
			case 'Shipment':
				require_once DOL_DOCUMENT_ROOT.'/expedition/class/expedition.class.php';
				$origin = new Expedition($this->db);
				break;
			case 'Dispatch':
				require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.commande.class.php';
				$origin = new CommandeFournisseur($this->db);
				break;
			case 'Purchase':
				require_once DOL_DOCUMENT_ROOT.'/fourn/class/fournisseur.commande.class.php';
				$origin = new CommandeFournisseur($this->db);
				break;
			case 'Inventory':
				require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$origin = new Product($this->db);
				break;
			case 'InventoryPlus':
				require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$origin = new Product($this->db);
				break;
			case 'OrderProduct':
				require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$origin = new Product($this->db);
				break;
			case 'ManufactureOrderProduct':
				require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$origin = new Product($this->db);
				break;
			case 'Remove':
				require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$origin = new Product($this->db);
				break;
			case 'PurchaseProducts':
				require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
				$origin = new Product($this->db);
				break;
			case 'ManufactureOrder':
				if (self::checkDolVersion(0, '11.0', '')) {
					require_once DOL_DOCUMENT_ROOT.'/mrp/class/mo.class.php';
					$origin = new Mo($this->db);
				}
				break;
			case 'Prospect':
				require_once DOL_DOCUMENT_ROOT.'/societe/class/societe.class.php';
				$origin = new Societe($this->db);
				break;
			default:
				break;
		}

		return $origin;
	}

	/**
	 * Natural string search with AND, OR, NOT, ^ and $ operators
	 * @param string $haystack The string to search in
	 * @param string $needle The search string with operators
	 * @param bool $case_sensitive Whether the search is case sensitive
	 * @return bool True if the search matches, false otherwise
	*/
	public static function natural_string_search($haystack, $needle, $case_sensitive = false) {
		$needle = trim($needle);

		// Handle OR conditions
		$or_terms = explode('|', $needle);
		$results = [];

		foreach ($or_terms as $term) {
			$term = trim($term);

			// Handle NOT conditions
			if (strpos($term, '!') === 0) {
				$term = substr($term, 1);
				$found = $case_sensitive ?
					strpos($haystack, $term) !== false :
					stripos($haystack, $term) !== false;
				if ($found) return false; // NOT condition failed
			} else {
				// Handle start/end anchors
				$pattern = '/';
				if (strpos($term, '^') === 0) {
					$pattern .= '^';
					$term = substr($term, 1);
				}
				if (strrpos($term, '$') === strlen($term) - 1) {
					$pattern .= '$';
					$term = substr($term, 0, -1);
				} else {
					$pattern .= '.*';
				}
				$pattern .= preg_quote($term, '/') . '/';
				if (!$case_sensitive) $pattern .= 'i';

				if (!preg_match($pattern, $haystack)) {
					return false; // AND condition failed
				}
			}
		}

		return true;
	}

	/**
	 * Output the signature file into the PDF object.
	 *
	 * @param 	TCPDF 		$pdf		PDF handler
	 * @param	Translate	$langs		Language
	 * @param	array<string,int|float|string|mixed[]>		$params		Array of params
	 * @return	void
	 */
	public static function printSignatureImage(TCPDF $pdf, $langs, $params)
	{
		$default_font_size = pdf_getPDFFontSize($langs);	// Must be after pdf_getInstance
		$default_font = pdf_getPDFFont($langs);	// Must be
		$xforimgstart = $params['xforimgstart'];
		$yforimgstart = $params['yforimgstart'];
		$wforimg = $params['wforimg'];

		$pdf->SetXY($xforimgstart, $yforimgstart + round($wforimg / 4) - 4);
		$pdf->SetFont($default_font, '', $default_font_size - 1);
		$pdf->SetTextColor(80, 80, 80);
		$pdf->MultiCell($wforimg, 4, $langs->trans("Signature") . ': ' . dol_print_date(dol_now(), "day", false, $langs, true). ' - '.$params['online_sign_name'], 0, 'L');
		//$pdf->SetXY($xforimgstart, $yforimgstart + round($wforimg / 4));
		//$pdf->MultiCell($wforimg, 4, $langs->trans("Lastname") . ': ' . $online_sign_name, 0, 'L');

		$pdf->Image($params['pathtoimage'], $xforimgstart, $yforimgstart, $wforimg, round($wforimg / 4));

		return;
	}
}
