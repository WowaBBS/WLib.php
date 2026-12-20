<?
NameSpace WLib\UnitTest\Expect\Value;
  Use \WLib\UnitTest\Compare\T_Diff As TCompareDiff;
  Use \WLib\UnitTest\Compare\T_Root As TCompareRoot;

  $Loader->Load_Type('/UnitTest/Expect');

Class T_Contains Extends \WLib\UnitTest\T_Expect
{
  Const Type ='Value';
  Const Name ='Contains';
  Const Names=['Contains'];

  Var $Value   =Null;
  Var $IsString=False;

  Function __Construct(Array $Args=[])
  {
    $this->Value=$Args['Value']?? Null;
    $this->IsString=Is_String($this->Value);
  }

  Static Function Create(Array $Args):\WLib\UnitTest\T_Expect
  {
    Return New Self(['Value'=>$Args[0]?? Null]);
  }

  Function Match($Actual, String $Path, TCompareRoot $Root):TCompareDiff
  {
    If(Is_String($Actual))
    {
      If(!$this->IsString)
        Return $this->_Fail($Path, $Actual, 'expected a string substring');
      If(Str_Contains($Actual, $this->Value))
        Return $this->_Pass();
      Return $this->_Fail($Path, $Actual, ['does not contain ', $this->Value]);
    }
    If(Is_Array($Actual))
    {
      If(In_Array($this->Value, $Actual, True))
        Return $this->_Pass();
      Return $this->_Fail($Path, $Actual, ['does not contain value ', $this->Value]);
    }
    Return $this->_Fail($Path, $Actual, 'expected a string or array, got '.GetType($Actual));
  }

  Function Describe():Array { Return ['contains ', $this->Value]; }

  Function ToArray():Array { Return [Self::Name, $this->Value]; }
}
