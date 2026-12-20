<?
NameSpace WLib\UnitTest\Expect\String;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_StringContains Extends \WLib\UnitTest\T_Expect
{
  Const Type ='String';
  Const Name ='StringContains';
  Const Names=['StringContains'];

  Var $Substring='';

  Function __Construct(Array $Args=[])
  {
    $this->Substring=(String)($Args['Substring']?? '');
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self(['Substring'=>$Args[0]?? '']);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    If(!Is_String($Actual))
      Return $this->_Fail($Path, $Actual, 'expected a string, got '.GetType($Actual));
    If(!Str_Contains($Actual, $this->Substring))
      Return $this->_Fail($Path, $Actual, ['does not contain ', $this->Substring]);
    Return $this->_Pass();
  }

  Function Describe():Array { Return ['string contains ', $this->Substring]; }

  Function ToArray():Array { Return [Self::Name, $this->Substring]; }
}
