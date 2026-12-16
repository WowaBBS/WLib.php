<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare/Array');

//****************************************************************
// Objects: same class, then the same field-by-field walk as arrays.
// Identity = False (default) compares fields; Identity = True compares
// the instances themselves (===).

Class T_Object Extends T_Array
{
  Var $Identity=False;

  Function __Construct(Array $Args=[])
  {
    $this->Identity=$Args['Identity']?? $this->Identity;
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root):T_Diff
  {
    If(!Is_Object($Expected) || !Is_Object($Actual))
      Return T_Diff::Make($Path, $Expected, $Actual,
        'type '.GetType($Expected).' vs '.GetType($Actual));

    If(Get_Class($Expected)!==Get_Class($Actual))
      Return T_Diff::Make($Path, $Expected, $Actual,
        'class '.Get_Class($Expected).' vs '.Get_Class($Actual));

    If($this->Identity)
      Return $Expected===$Actual? T_Diff::Equal()
        :T_Diff::Make($Path, $Expected, $Actual, 'objects are not the same instance');

    $Id=Spl_Object_Id($Expected);
    If($Seen[$Id]??False)
      Return T_Diff::Equal(); // a reference cycle: already being compared
    $Seen[$Id]=True;

    Return Parent::_Diff((Array)$Expected, (Array)$Actual, $Path, $Seen, $Root);
  }
}
