<?
NameSpace WLib\UnitTest\Expect\Test;
  $Loader->Load_Type('/UnitTest/Expect');

  Use \WLib\UnitTest\T_Expect;
  Use \WLib\UnitTest\Compare\T_Diff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

Class T_Always Extends T_Expect
{
  Const Type ='Test';
  Const Name ='Always';
  Const Names=['Always'];

  Static Function Create(Array $Args):T_Expect
  {
    Return New Self();
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):T_Diff
  {
    Return $this->_Pass();
  }

  Function Describe():Array { Return ['always']; }

  Function ToArray():Array { Return [Self::Name]; }
}
