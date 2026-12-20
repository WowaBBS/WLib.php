<?
NameSpace WLib\UnitTest\Compare;
  $Loader->Load_Type('/UnitTest/Compare');

//****************************************************************
// Cast: both values are cast to Type, then the root's comparer for that
// type does the comparison. Type is a field of this comparer:
//
//   T_Compare::Cast('Int')

Class T_Cast Extends \WLib\UnitTest\T_Compare
{
  Var $Type='Int';

  Function __Construct(Array $Args=[])
  {
    $this->Type=$Args['Type']?? $this->Type;
  }

  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, T_Root $Root):T_Diff
  {
    $Expected =$this->_Cast($Expected ,$this->Type);
    $Actual   =$this->_Cast($Actual   ,$this->Type);

    Return $Root->ByType($this->Type)->_Compare($Expected, $Actual, $Path, $Seen, $Root);
  }

  Protected Function _Cast($Value, String $Type)
  {
    Return Match($Type)
    {
      'Int'    =>(Int    )$Value,
      'Float'  =>(Float  )$Value,
      'String' =>(String )$Value,
      'Bool'   =>(Bool   )$Value,
      default  =>Throw New \InvalidArgumentException('Unknown cast type '.$Type),
    };
  }
}
