<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Strings. CaseSensitive, Trim and Strict are fields of this comparer:
//
//   T_Compare::String(['CaseSensitive'=>False, 'Trim'=>True])

Class T_String Extends \WLib\UnitTest\T_Compare
{
  Var $Strict       =True;
  Var $CaseSensitive=True;
  Var $Trim         =False;

  Function __Construct(Array $Args=[])
  {
    $this->Strict       =$Args['Strict'       ]?? $this->Strict       ;
    $this->CaseSensitive=$Args['CaseSensitive']?? $this->CaseSensitive;
    $this->Trim         =$Args['Trim'         ]?? $this->Trim         ;
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root):T_Diff
  {
    If(!Is_String($Expected) || !Is_String($Actual))
    {
      If($this->Strict || GetType($Expected)!==GetType($Actual))
        Return T_Diff::Make($Path, $Expected, $Actual,
          'type '.GetType($Expected).' vs '.GetType($Actual));
      Return $Expected==$Actual? T_Diff::Equal():T_Diff::Make($Path, $Expected, $Actual, 'values differ');
    }

    $E=$Expected;
    $A=$Actual;

    If($this->Trim)
    {
      $E=Trim($E);
      $A=Trim($A);
    }
    If(!$this->CaseSensitive)
    {
      $E=StrToLower($E);
      $A=StrToLower($A);
    }
    Return $E===$A? T_Diff::Equal():T_Diff::Make($Path, $Expected, $Actual, 'strings differ');
  }
}
