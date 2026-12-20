<?
NameSpace WLib\UnitTest\Expect\Number;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_Positive Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Number';
  Const Name ='Positive';
  Const Names=['Positive'];

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self();
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    $Type=GetType($Actual);
    If($Type!=='integer' && $Type!=='double')
      Return $this->_Fail($Path, $Actual, 'expected a number');
    If($Actual <= 0 || ($Type==='double' && Is_Nan($Actual)))
      Return $this->_Fail($Path, $Actual, 'expected a positive number');
    Return $this->_Pass();
  }

  Function Describe():Array { Return ['a positive number']; }

  Function ToArray():Array { Return [Self::Name]; }
}
