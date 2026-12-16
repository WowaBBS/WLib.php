<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Custom comparison: a callback decides. It returns
//   True   - equal
//   False  - not equal (generic message)
//   String - not equal, the string is the reason

Class T_Call Extends \WLib\UnitTest\T_Compare
{
  Var $CallBack=Null;

  Function __Construct(Array $Args=[])
  {
    $this->CallBack=$Args['CallBack']?? $this->CallBack;
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root)
  {
    If(!$this->CallBack)
      Return $this->_MakeDiff($Path, $Expected, $Actual, 'no callback');

    $Res=($this->CallBack)($Expected, $Actual, $Path, $Root);
    If($Res===True || $Res===Null)
      Return Null;
    If($Res===False)
      Return $this->_MakeDiff($Path, $Expected, $Actual, 'custom comparison failed');
    Return $this->_MakeDiff($Path, $Expected, $Actual, (String)$Res);
  }
}
